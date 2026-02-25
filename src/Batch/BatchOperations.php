<?php

namespace Drupal\dreamsteps_installer\Batch;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Provides batch operations for dreamSteps installer.
 */
class BatchOperations {

  /**
   * Batch operation: Install modules.
   */
  public static function installModules($modules, &$context) {
    if (!isset($context['results']['installed_modules'])) {
      $context['results']['installed_modules'] = [];
    }

    try {
      $module_installer = \Drupal::service('module_installer');
      $module_installer->install($modules);

      $context['results']['installed_modules'] = array_merge(
        $context['results']['installed_modules'],
        $modules
      );
      $context['message'] = new TranslatableMarkup('Installed @count modules', [
        '@count' => count($modules),
      ]);
    }
    catch (\Exception $e) {
      $context['results']['errors'][] = new TranslatableMarkup('Failed to install modules: @error', [
        '@error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Batch operation: Create content type.
   */
  public static function createContentType($type_key, $type_info, &$context) {
    if (!isset($context['results']['content_types'])) {
      $context['results']['content_types'] = [];
    }

    try {
      $entity_type_manager = \Drupal::entityTypeManager();

      // Check if content type already exists.
      $existing_type = $entity_type_manager->getStorage('node_type')->load($type_key);
      $type_created = FALSE;

      if (!$existing_type) {
        $node_type = $entity_type_manager->getStorage('node_type')->create([
          'type' => $type_key,
          'name' => $type_info['label'] ?? ucfirst($type_key),
          'description' => $type_info['description'] ?? '',
        ]);
        $node_type->save();
        $type_created = TRUE;
      }

      // Create fields if defined - check each field individually.
      $fields_created = 0;
      if (!empty($type_info['fields'])) {
        $fields_created = static::createContentTypeFields($type_key, $type_info['fields']);
      }

      // Build appropriate message.
      if ($type_created) {
        $context['results']['content_types'][] = $type_info['label'] ?? $type_key;
        $context['message'] = new TranslatableMarkup('Created content type: @type with @count fields', [
          '@type' => $type_info['label'] ?? $type_key,
          '@count' => $fields_created,
        ]);
      }
      elseif ($fields_created > 0) {
        $context['results']['content_types'][] = $type_info['label'] ?? $type_key;
        $context['message'] = new TranslatableMarkup('Content type @type exists, added @count new fields', [
          '@type' => $type_info['label'] ?? $type_key,
          '@count' => $fields_created,
        ]);
      }
      else {
        $context['message'] = new TranslatableMarkup('Content type @type exists with all fields', [
          '@type' => $type_info['label'] ?? $type_key,
        ]);
      }
    }
    catch (\Exception $e) {
      $context['results']['errors'][] = new TranslatableMarkup('Failed to create content type @type: @error', [
        '@type' => $type_key,
        '@error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Batch operation: Create taxonomy vocabulary and terms.
   */
  public static function createTaxonomy($vocab_key, $vocab_info, &$context) {
    if (!isset($context['results']['taxonomies'])) {
      $context['results']['taxonomies'] = [];
    }

    try {
      $entity_type_manager = \Drupal::entityTypeManager();

      // Check if vocabulary exists.
      $existing_vocab = $entity_type_manager->getStorage('taxonomy_vocabulary')->load($vocab_key);

      if (!$existing_vocab) {
        $vocabulary = $entity_type_manager->getStorage('taxonomy_vocabulary')->create([
          'vid' => $vocab_key,
          'name' => $vocab_info['label'] ?? ucfirst($vocab_key),
          'description' => $vocab_info['description'] ?? '',
        ]);
        $vocabulary->save();
      }

      // Create terms.
      if (!empty($vocab_info['terms'])) {
        $term_count = 0;
        foreach ($vocab_info['terms'] as $term_key => $term_info) {
          $term_name = is_array($term_info) ? ($term_info['name'] ?? '') : $term_info;

          if (!empty($term_name)) {
            // Check if term already exists.
            $existing_terms = $entity_type_manager->getStorage('taxonomy_term')
              ->loadByProperties([
                'vid' => $vocab_key,
                'name' => $term_name,
              ]);

            if (empty($existing_terms)) {
              $term = $entity_type_manager->getStorage('taxonomy_term')->create([
                'vid' => $vocab_key,
                'name' => $term_name,
                'description' => is_array($term_info) ? ($term_info['description'] ?? '') : '',
              ]);
              $term->save();
              $term_count++;
            }
          }
        }

        $context['results']['taxonomies'][] = ($vocab_info['label'] ?? $vocab_key) . " ($term_count terms)";
        $context['message'] = new TranslatableMarkup('Created taxonomy: @vocab with @count terms', [
          '@vocab' => $vocab_info['label'] ?? $vocab_key,
          '@count' => $term_count,
        ]);
      }
    }
    catch (\Exception $e) {
      $context['results']['errors'][] = new TranslatableMarkup('Failed to create taxonomy @vocab: @error', [
        '@vocab' => $vocab_key,
        '@error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Batch operation: Create menu items.
   */
  public static function createMenu($menu_key, $menu_data, &$context) {
    if (!isset($context['results']['menus'])) {
      $context['results']['menus'] = [];
    }

    try {
      $menu_link_manager = \Drupal::service('plugin.manager.menu.link');

      // Handle both old structure (direct items) and new structure (title + items).
      $menu_items = $menu_data['items'] ?? $menu_data;
      $menu_title = $menu_data['title'] ?? ucfirst(str_replace('_', ' ', $menu_key));

      if (!empty($menu_items) && is_array($menu_items)) {
        $created_count = 0;
        foreach ($menu_items as $item_key => $menu_item) {
          // Handle both string format and object format.
          $item_title = is_array($menu_item) ? ($menu_item['title'] ?? '') : $menu_item;
          $item_link = is_array($menu_item) ? ($menu_item['link'] ?? 'route:<front>') : 'route:<front>';
          $item_weight = is_array($menu_item) ? ($menu_item['weight'] ?? 0) : 0;

          if (!empty($item_title)) {
            $menu_link_manager->addDefinition('dreamsteps.' . $menu_key . '.' . $item_key, [
              'title' => $item_title,
              'route_name' => $item_link === 'route:<front>' ? '<front>' : 'entity.node.canonical',
              'menu_name' => $menu_key,
              'weight' => $item_weight,
            ]);
            $created_count++;
          }
        }

        $context['results']['menus'][] = "$menu_title ($created_count items)";
        $context['message'] = new TranslatableMarkup('Created menu: @menu with @count items', [
          '@menu' => $menu_title,
          '@count' => $created_count,
        ]);
      }
    }
    catch (\Exception $e) {
      $context['results']['errors'][] = new TranslatableMarkup('Failed to create menu @menu: @error', [
        '@menu' => $menu_key,
        '@error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Batch operation: Create content.
   */
  public static function createContent($content_type, $item_key, $item_data, &$context) {
    if (!isset($context['results']['content'])) {
      $context['results']['content'] = [];
    }

    try {
      $entity_type_manager = \Drupal::entityTypeManager();
      $field_manager = \Drupal::service('entity_field.manager');

      // Get field definitions for this content type.
      $field_definitions = $field_manager->getFieldDefinitions('node', $content_type);

      $node_data = [
        'type' => $content_type,
        'title' => $item_data['title'] ?? 'Untitled',
        'status' => 1,
      ];

      // Add body if present.
      if (!empty($item_data['body'])) {
        $node_data['body'] = [
          'value' => $item_data['body'],
          'format' => $item_data['format'] ?? 'full_html',
        ];
      }

      // Process other fields - check for image URLs and create media entities.
      $skip_fields = ['title', 'body', 'format', 'is_front', 'path', 'description', 'view_blocks'];

      foreach ($item_data as $field_name => $field_value) {
        // Skip non-field data.
        if (in_array($field_name, $skip_fields)) {
          continue;
        }

        // Check if field exists on this content type.
        if (!isset($field_definitions[$field_name])) {
          continue;
        }

        $field_definition = $field_definitions[$field_name];
        $field_type = $field_definition->getType();

        // Handle entity reference fields with image URLs.
        if ($field_type === 'entity_reference' && is_string($field_value)) {
          // Get target type from field definition.
          $settings = $field_definition->getSettings();
          $target_type = $settings['target_type'] ?? '';

          // If it's a media reference and value looks like a URL or local path, create media entity.
          if ($target_type === 'media' &&
              (strpos($field_value, 'http://') === 0 ||
               strpos($field_value, 'https://') === 0 ||
               strpos($field_value, './assets/') === 0 ||
               strpos($field_value, '/assets/') === 0)) {
            $media_entity = static::createMediaFromUrl($field_value, $field_name);
            if ($media_entity) {
              $node_data[$field_name] = ['target_id' => $media_entity->id()];
            }
          }
          continue;
        }

        // Handle entity reference fields with arrays (e.g., taxonomy terms).
        if ($field_type === 'entity_reference' && is_array($field_value)) {
          $settings = $field_definition->getSettings();
          $target_type = $settings['target_type'] ?? '';

          // Handle taxonomy term references.
          if ($target_type === 'taxonomy_term') {
            $handler_settings = $settings['handler_settings'] ?? [];
            $target_bundles = $handler_settings['target_bundles'] ?? [];
            $vocabulary = !empty($target_bundles) ? reset($target_bundles) : '';

            if ($vocabulary) {
              $term_ids = [];
              foreach ($field_value as $term_name) {
                // Load term by name and vocabulary.
                $terms = $entity_type_manager->getStorage('taxonomy_term')
                  ->loadByProperties([
                    'vid' => $vocabulary,
                    'name' => $term_name,
                  ]);
                if (!empty($terms)) {
                  $term = reset($terms);
                  $term_ids[] = ['target_id' => $term->id()];
                }
              }
              if (!empty($term_ids)) {
                $node_data[$field_name] = $term_ids;
              }
            }
          }
          continue;
        }

        // Handle image fields with string values.
        if ($field_type === 'image' && is_string($field_value)) {
          // Create file from URL or local path.
          if (strpos($field_value, 'http://') === 0 ||
              strpos($field_value, 'https://') === 0 ||
              strpos($field_value, './assets/') === 0 ||
              strpos($field_value, '/assets/') === 0) {
            $file = static::createFileFromUrl($field_value, $field_name);
            if ($file) {
              $node_data[$field_name] = [
                'target_id' => $file->id(),
                'alt' => $item_data['title'] ?? 'Image',
              ];
            }
          }
          continue;
        }

        // Add text and simple fields only.
        if (in_array($field_type, ['text_long', 'string', 'string_long', 'list_string', 'datetime', 'email', 'boolean'])) {
          $node_data[$field_name] = $field_value;
        }
      }

      // Initialize canvas field if it exists for the content type.
      if (isset($field_definitions['field_canvas']) && $field_definitions['field_canvas']->getType() === 'component_tree') {
        // Canvas field will be initialized automatically by the field type.
        // We just need to ensure it's not skipped during creation.
        if (!isset($node_data['field_canvas'])) {
          $node_data['field_canvas'] = [];
        }
      }

      $node = $entity_type_manager->getStorage('node')->create($node_data);
      $node->save();

      // Create URL alias if path is specified.
      if (!empty($item_data['path'])) {
        $path_alias_storage = $entity_type_manager->getStorage('path_alias');
        $path_alias_storage->create([
          'path' => '/node/' . $node->id(),
          'alias' => $item_data['path'],
          'langcode' => 'en',
        ])->save();
      }

      // Set as front page if specified.
      if (!empty($item_data['is_front'])) {
        \Drupal::configFactory()->getEditable('system.site')
          ->set('page.front', '/node/' . $node->id())
          ->save();
      }

      $context['results']['content'][] = $item_data['title'] ?? 'Untitled';
      $context['message'] = new TranslatableMarkup('Created content: @title', [
        '@title' => $item_data['title'] ?? 'Untitled',
      ]);
    }
    catch (\Exception $e) {
      $context['results']['errors'][] = new TranslatableMarkup('Failed to create content @title: @error', [
        '@title' => $item_data['title'] ?? $item_key,
        '@error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Batch operation: Create view.
   */
  public static function createView($view_key, $view_info, &$context) {
    if (!isset($context['results']['views'])) {
      $context['results']['views'] = [];
    }

    try {
      // View creation is complex and typically requires configuration arrays.
      // For now, log that we would create the view.
      $context['results']['views'][] = $view_info['label'] ?? $view_key;
      $context['message'] = new TranslatableMarkup('Prepared view: @view', [
        '@view' => $view_info['label'] ?? $view_key,
      ]);

      // TODO: Implement full view creation based on view_info structure.
    }
    catch (\Exception $e) {
      $context['results']['errors'][] = new TranslatableMarkup('Failed to create view @view: @error', [
        '@view' => $view_key,
        '@error' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Batch finished callback.
   */
  public static function finished($success, $results, $operations) {
    $messenger = \Drupal::messenger();
    $state = \Drupal::state();

    if ($success) {
      // Mark wizard as completed.
      $state->set('dreamsteps.wizard_completed', TRUE);
      $state->set('dreamsteps.installation_date', time());

      // Display summary.
      $summary = [];

      if (!empty($results['installed_modules'])) {
        $summary[] = new TranslatableMarkup('Installed @count modules', [
          '@count' => count($results['installed_modules']),
        ]);
      }

      if (!empty($results['content_types'])) {
        $summary[] = new TranslatableMarkup('Created @count content types', [
          '@count' => count($results['content_types']),
        ]);
      }

      if (!empty($results['taxonomies'])) {
        $summary[] = new TranslatableMarkup('Created @count taxonomies', [
          '@count' => count($results['taxonomies']),
        ]);
      }

      if (!empty($results['menus'])) {
        $summary[] = new TranslatableMarkup('Created @count menus', [
          '@count' => count($results['menus']),
        ]);
      }

      if (!empty($results['content'])) {
        $summary[] = new TranslatableMarkup('Created @count content items', [
          '@count' => count($results['content']),
        ]);
      }

      if (!empty($results['views'])) {
        $summary[] = new TranslatableMarkup('Prepared @count views', [
          '@count' => count($results['views']),
        ]);
      }

      $messenger->addStatus(new TranslatableMarkup('Installation completed successfully!'));
      if (!empty($summary)) {
        $messenger->addStatus([
          '#markup' => '<ul><li>' . implode('</li><li>', $summary) . '</li></ul>',
        ]);
      }

      // Display errors if any.
      if (!empty($results['errors'])) {
        foreach ($results['errors'] as $error) {
          $messenger->addWarning($error);
        }
      }
    }
    else {
      $messenger->addError(new TranslatableMarkup('Installation finished with errors.'));
    }
  }

  /**
   * Helper: Create fields for content type.
   *
   * @param string $type_key
   *   The content type machine name.
   * @param array $fields
   *   Array of field definitions.
   *
   * @return int
   *   Number of fields created.
   */
  protected static function createContentTypeFields($type_key, $fields) {
    $entity_type_manager = \Drupal::entityTypeManager();
    $fields_created = 0;

    foreach ($fields as $field_name => $field_info) {
      $field_storage_id = 'node.' . $field_name;
      $field_id = 'node.' . $type_key . '.' . $field_name;

      // Check if field instance already exists for this bundle.
      $existing_field = $entity_type_manager->getStorage('field_config')->load($field_id);

      if (!$existing_field) {
        // Create field storage if it doesn't exist.
        if (!$entity_type_manager->getStorage('field_storage_config')->load($field_storage_id)) {
          $storage_config = [
            'field_name' => $field_name,
            'entity_type' => 'node',
            'type' => $field_info['type'] ?? 'string',
            'cardinality' => $field_info['cardinality'] ?? 1,
          ];

          // Add settings for entity_reference fields.
          if (($field_info['type'] ?? '') === 'entity_reference') {
            $storage_config['settings'] = [
              'target_type' => $field_info['target_type'] ?? 'node',
            ];
          }

          // Add settings for component_tree fields (Canvas).
          if (($field_info['type'] ?? '') === 'component_tree') {
            $storage_config['settings'] = [];
          }

          $field_storage = $entity_type_manager->getStorage('field_storage_config')->create($storage_config);
          $field_storage->save();
        }

        // Create field instance for this content type.
        $field_config = [
          'field_name' => $field_name,
          'entity_type' => 'node',
          'bundle' => $type_key,
          'label' => $field_info['label'] ?? ucfirst(str_replace('_', ' ', $field_name)),
          'required' => $field_info['required'] ?? FALSE,
        ];

        // Add handler settings for entity_reference fields with target_bundle.
        if (($field_info['type'] ?? '') === 'entity_reference' && !empty($field_info['target_bundle'])) {
          $field_config['settings'] = [
            'handler' => 'default:' . ($field_info['target_type'] ?? 'node'),
            'handler_settings' => [
              'target_bundles' => [
                $field_info['target_bundle'] => $field_info['target_bundle'],
              ],
            ],
          ];
        }

        $field = $entity_type_manager->getStorage('field_config')->create($field_config);
        $field->save();
        $fields_created++;

        // Configure form display for component_tree fields (Canvas).
        if (($field_info['type'] ?? '') === 'component_tree') {
          $display_repository = \Drupal::service('entity_display.repository');
          $form_display = $display_repository->getFormDisplay('node', $type_key, 'default');

          $form_display->setComponent($field_name, [
            'type' => 'canvas',
            'weight' => 10,
            'settings' => [],
            'third_party_settings' => [],
          ]);
          $form_display->save();
        }
      }
    }

    return $fields_created;
  }

  /**
   * Helper: Create media entity from URL or local path.
   *
   * @param string $url
   *   The image URL or local path (e.g., ./assets/image.png).
   * @param string $field_name
   *   The field name (for naming the file).
   *
   * @return \Drupal\media\Entity\Media|null
   *   The created media entity or NULL on failure.
   */
  protected static function createMediaFromUrl($url, $field_name) {
    try {
      // Download or copy the file first.
      $file = static::createFileFromUrl($url, $field_name);
      if (!$file) {
        return NULL;
      }

      // Create media entity.
      $entity_type_manager = \Drupal::entityTypeManager();

      // Extract filename - handle both URLs and local paths.
      if (strpos($url, './assets/') === 0 || strpos($url, '/assets/') === 0) {
        // Local asset path.
        $path_parts = pathinfo($url);
        $filename = $path_parts['filename'] ?? $field_name;
      }
      else {
        // URL.
        $url_parts = parse_url($url);
        $path_parts = pathinfo($url_parts['path'] ?? '');
        $filename = $path_parts['filename'] ?? $field_name;
      }

      $media = $entity_type_manager->getStorage('media')->create([
        'bundle' => 'image',
        'name' => $filename,
        'field_media_image' => [
          'target_id' => $file->id(),
          'alt' => $filename,
        ],
        'status' => 1,
      ]);
      $media->save();

      return $media;
    }
    catch (\Exception $e) {
      \Drupal::logger('dreamsteps_installer')->error('Failed to create media from @url: @error', [
        '@url' => $url,
        '@error' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

  /**
   * Helper: Create file entity from URL or local path.
   *
   * @param string $url
   *   The file URL or local path (e.g., ./assets/image.png).
   * @param string $field_name
   *   The field name (for naming the file).
   *
   * @return \Drupal\file\Entity\File|null
   *   The created file entity or NULL on failure.
   */
  protected static function createFileFromUrl($url, $field_name) {
    try {
      $image_data = NULL;
      $extension = 'png';

      // Check if it's a local asset path.
      if (strpos($url, './assets/') === 0 || strpos($url, '/assets/') === 0) {
        // Get module path.
        $module_path = \Drupal::service('extension.list.module')->getPath('dreamsteps_installer');

        // Clean up the path - remove leading ./ or /
        $relative_path = ltrim($url, './');
        $local_file = \Drupal::root() . '/' . $module_path . '/templates/' . $relative_path;

        // Check if file exists.
        if (file_exists($local_file)) {
          $image_data = file_get_contents($local_file);
          $path_parts = pathinfo($local_file);
          $extension = $path_parts['extension'] ?? 'png';
        }
        else {
          \Drupal::logger('dreamsteps_installer')->warning('Local asset file not found: @path', [
            '@path' => $local_file,
          ]);
          return NULL;
        }
      }
      // Handle HTTP/HTTPS URLs.
      elseif (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0) {
        $image_data = @file_get_contents($url);

        if ($image_data === FALSE) {
          \Drupal::logger('dreamsteps_installer')->warning('Failed to download image from @url', [
            '@url' => $url,
          ]);
          return NULL;
        }

        // Extract file extension from URL.
        $url_parts = parse_url($url);
        $path_parts = pathinfo($url_parts['path'] ?? '');
        $extension = $path_parts['extension'] ?? 'png';
      }
      else {
        \Drupal::logger('dreamsteps_installer')->warning('Unsupported image source: @url', [
          '@url' => $url,
        ]);
        return NULL;
      }

      // If we couldn't get image data, bail out.
      if ($image_data === NULL || $image_data === FALSE) {
        return NULL;
      }

      // Generate filename.
      $filename = preg_replace('/[^a-z0-9_\-]/', '_', strtolower($field_name)) . '_' . time() . '.' . $extension;

      // Define directory and ensure it exists.
      $directory = 'public://dreamsteps_images';
      \Drupal::service('file_system')->prepareDirectory($directory, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY);

      // Save file.
      $file = \Drupal::service('file.repository')->writeData($image_data, $directory . '/' . $filename, \Drupal\Core\File\FileSystemInterface::EXISTS_REPLACE);

      if ($file) {
        $file->setPermanent();
        $file->save();
        return $file;
      }

      return NULL;
    }
    catch (\Exception $e) {
      \Drupal::logger('dreamsteps_installer')->error('Failed to create file from @url: @error', [
        '@url' => $url,
        '@error' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

}
