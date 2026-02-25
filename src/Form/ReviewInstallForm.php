<?php

namespace Drupal\dreamsteps_installer\Form;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ModuleInstallerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\dreamsteps_installer\WizardStepsTrait;
use Drupal\dreamsteps_installer\Batch\BatchOperations;

/**
 * Provides Step 5: Review & Install form for dreamSteps installation.
 */
class ReviewInstallForm extends FormBase {

  use WizardStepsTrait;

  /**
   * Constructs a ReviewInstallForm object.
   *
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler service.
   * @param \Drupal\Core\Extension\ModuleInstallerInterface $moduleInstaller
   *   The module installer service.
   * @param \Drupal\Core\Extension\ModuleExtensionList $moduleExtensionList
   *   The module extension list service.
   */
  public function __construct(
    private readonly StateInterface $state,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ModuleInstallerInterface $moduleInstaller,
    private readonly ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('state'),
      $container->get('module_handler'),
      $container->get('module_installer'),
      $container->get('extension.list.module')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'dreamsteps_review_install_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = $this->wrapInContainer($form);

    $form['logo'] = $this->getWizardHeader();
    $form['steps'] = $this->getStepIndicator(5);

    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-wizard-header">
        <h2>' . $this->t('Step 5: Review & Install') . '</h2>
        <p>' . $this->t('Review your selections and complete the installation.') . '</p>
      </div>',
    ];

    // Get all saved settings.
    $selected_category = $this->state->get('dreamsteps.selected_category', 'none');
    $selected_template = $this->state->get('dreamsteps.selected_template', 'base_theme');
    $required_modules = $this->state->get('dreamsteps.required_modules', []);
    $media_type = $this->state->get('dreamsteps.media_type', 'placeholder');
    $layout_type = $this->state->get('dreamsteps.layout_type', 'wide');
    $container_width = $this->state->get('dreamsteps.container_width', '1200');
    $font_family = $this->state->get('dreamsteps.font_family', 'roboto');
    $base_font_size = $this->state->get('dreamsteps.base_font_size', '16');

    // Load filtered template data (contains only user selections).
    $template_data = $this->state->get('dreamsteps.template_data', []);

    // If no filtered data, load from template file.
    if (empty($template_data)) {
      $template_data = $this->loadTemplateData($selected_category, $selected_template);
    }

    $form['review_container'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['ds-review-container']],
    ];

    // Template Information.
    $form['review_container']['template_section'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-review-section">
        <h3>' . $this->t('Template Selection') . '</h3>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Category:') . '</span>
          <span class="value">' . ucfirst($selected_category) . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Template:') . '</span>
          <span class="value">' . ($template_data['label'] ?? $selected_template) . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Description:') . '</span>
          <span class="value">' . ($template_data['description'] ?? $this->t('No description available')) . '</span>
        </div>
      </div>',
    ];

    // Content to be created.
    // Build content types list.
    $content_types_count = 0;
    $content_types_list = [];
    if (!empty($template_data['content_types']) && is_array($template_data['content_types'])) {
      foreach ($template_data['content_types'] as $type_key => $type_info) {
        $type_label = $type_info['label'] ?? ucfirst($type_key);
        $type_exists = \Drupal::entityTypeManager()
          ->getStorage('node_type')
          ->load($type_key);

        $status = $type_exists ? ' <em>(Existing)</em>' : ' <em>(New)</em>';
        $content_types_list[] = $type_label . $status;
        $content_types_count++;
      }
    }
    $content_types_display = !empty($content_types_list) ? implode('<br>', $content_types_list) : $this->t('None selected');

    // Build pages list for display.
    $pages_count = 0;
    $pages_list = '';
    if (!empty($template_data['content']['page']) && is_array($template_data['content']['page'])) {
      $page_titles = [];
      foreach ($template_data['content']['page'] as $page_key => $page_info) {
        $is_front = !empty($page_info['is_front']) ? ' <strong>(Homepage)</strong>' : '';
        $page_titles[] = $page_info['title'] . $is_front;
        $pages_count++;
      }
      $pages_list = !empty($page_titles) ? implode('<br>', $page_titles) : $this->t('None selected');
    }
    else {
      $pages_list = $this->t('None selected');
    }

    // Count total menu items across all menu types and build menu display.
    $menus_count = 0;
    $menus_display = [];
    if (!empty($template_data['menus']) && is_array($template_data['menus'])) {
      foreach ($template_data['menus'] as $menu_type => $menu_data) {
        if (is_array($menu_data)) {
          // Handle both old structure (direct items) and new structure (title + items).
          $menu_items = $menu_data['items'] ?? $menu_data;
          $menu_title = $menu_data['title'] ?? ucfirst(str_replace('_', ' ', $menu_type));

          if (!empty($menu_items) && is_array($menu_items)) {
            $item_names = [];
            foreach ($menu_items as $item_key => $menu_item) {
              // Handle both string format and object format with title/link/weight.
              $menu_item_title = is_array($menu_item) ? ($menu_item['title'] ?? '') : $menu_item;
              if (!empty($menu_item_title)) {
                $item_names[] = $menu_item_title;
                $menus_count++;
              }
            }

            if (!empty($item_names)) {
              $menus_display[] = '<strong>' . $menu_title . ':</strong> ' . implode(', ', $item_names);
            }
          }
        }
      }
    }
    $menus_list = !empty($menus_display) ? implode('<br>', $menus_display) : $this->t('None selected');

    // Build taxonomy display.
    $taxonomy_count = 0;
    $taxonomy_display = [];
    if (!empty($template_data['taxonomy']) && is_array($template_data['taxonomy'])) {
      foreach ($template_data['taxonomy'] as $vocab_key => $vocab_info) {
        $vocab_label = $vocab_info['label'] ?? ucfirst($vocab_key);
        $vocab_exists = \Drupal::entityTypeManager()
          ->getStorage('taxonomy_vocabulary')
          ->load($vocab_key);

        $vocab_status = $vocab_exists ? ' <em>(Existing)</em>' : ' <em>(New)</em>';

        // Count and list terms.
        $terms_count = 0;
        $term_names = [];
        if (!empty($vocab_info['terms']) && is_array($vocab_info['terms'])) {
          foreach ($vocab_info['terms'] as $term_key => $term_info) {
            $term_name = is_array($term_info) ? ($term_info['name'] ?? '') : $term_info;
            if (!empty($term_name)) {
              $term_names[] = $term_name;
              $terms_count++;
            }
          }
        }

        if ($terms_count > 0) {
          $taxonomy_display[] = '<strong>' . $vocab_label . $vocab_status . ':</strong> ' . $terms_count . ' ' . $this->formatPlural($terms_count, 'term', 'terms') . ' (' . implode(', ', $term_names) . ')';
          $taxonomy_count += $terms_count;
        }
      }
    }
    $taxonomy_list = !empty($taxonomy_display) ? implode('<br>', $taxonomy_display) : $this->t('None selected');

    // Count content items by type.
    $content_counts = [];
    $total_content_items = 0;
    if (!empty($template_data['content']) && is_array($template_data['content'])) {
      foreach ($template_data['content'] as $content_type => $items) {
        if (is_array($items) && !empty($items)) {
          $count = count($items);
          $total_content_items += $count;
          $type_label = $template_data['content_types'][$content_type]['label'] ?? ucfirst($content_type);
          $content_counts[] = '<strong>' . $type_label . ':</strong> ' . $count . ' ' . $this->formatPlural($count, 'item', 'items');
        }
      }
    }
    $content_counts_display = !empty($content_counts) ? implode('<br>', $content_counts) : $this->t('None');

    // Count views.
    $views_count = 0;
    $views_list = [];
    if (!empty($template_data['views']) && is_array($template_data['views'])) {
      $views_count = count($template_data['views']);
      foreach ($template_data['views'] as $view_key => $view_info) {
        $views_list[] = $view_info['label'] ?? $view_key;
      }
    }
    $views_list_display = !empty($views_list) ? implode(', ', $views_list) : $this->t('None');

    $form['review_container']['content_section'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-review-section">
        <h3>' . $this->t('Content Creation') . '</h3>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Content Types:') . '</span>
          <span class="value">' . $content_types_count . ' ' . $this->formatPlural($content_types_count, 'type', 'types') . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Content Types List:') . '</span>
          <span class="value">' . $content_types_display . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Pages:') . '</span>
          <span class="value">' . $pages_count . ' ' . $this->formatPlural($pages_count, 'page', 'pages') . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Pages List:') . '</span>
          <span class="value">' . $pages_list . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Taxonomy Terms:') . '</span>
          <span class="value">' . $taxonomy_count . ' ' . $this->formatPlural($taxonomy_count, 'term', 'terms') . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Taxonomy Details:') . '</span>
          <span class="value">' . $taxonomy_list . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Sample Content:') . '</span>
          <span class="value">' . $total_content_items . ' ' . $this->formatPlural($total_content_items, 'item', 'items') . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Content Breakdown:') . '</span>
          <span class="value">' . $content_counts_display . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Views & Blocks:') . '</span>
          <span class="value">' . $views_count . ' ' . $this->formatPlural($views_count, 'view', 'views') . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Views List:') . '</span>
          <span class="value">' . $views_list_display . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Menu Items:') . '</span>
          <span class="value">' . $menus_count . ' ' . $this->formatPlural($menus_count, 'item', 'items') . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Menu Details:') . '</span>
          <span class="value">' . $menus_list . '</span>
        </div>
      </div>',
    ];

    // Required modules.
    $modules_count = count($required_modules);
    $modules_list_items = [];

    if (!empty($required_modules) && !empty($template_data['required_modules'])) {
      foreach ($required_modules as $module_key) {
        if (isset($template_data['required_modules'][$module_key])) {
          $module_info = $template_data['required_modules'][$module_key];
          $module_label = $module_info['label'] ?? ucfirst(str_replace('_', ' ', $module_key));
          $module_type = $module_info['type'] ?? 'contrib';

          $type_badge = $module_type === 'core' ? ' <em>(Core)</em>' : ' <em>(Contrib)</em>';
          $modules_list_items[] = $module_label . $type_badge;
        }
        else {
          // Fallback if module info not found.
          $modules_list_items[] = ucfirst(str_replace('_', ' ', $module_key));
        }
      }
    }

    $modules_list = !empty($modules_list_items)
      ? implode('<br>', $modules_list_items)
      : $this->t('None - All required modules are already enabled');

    $form['review_container']['modules_section'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-review-section">
        <h3>' . $this->t('Required Modules') . '</h3>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Modules to install:') . '</span>
          <span class="value">' . ($modules_count > 0 ? $modules_count . ' ' . $this->formatPlural($modules_count, 'module', 'modules') : $this->t('None')) . '</span>
        </div>' .
        ($modules_count > 0 ? '<div class="ds-review-item">
          <span class="label">' . $this->t('Module list:') . '</span>
          <span class="value">' . $modules_list . '</span>
        </div>' : '<div class="ds-review-item">
          <span class="value"><em>' . $modules_list . '</em></span>
        </div>') .
      '</div>',
    ];

    // Media settings.
    $media_labels = [
      'placeholder' => $this->t('Placeholder Images'),
      'ai_generated' => $this->t('AI Generated Images'),
      'stock_images' => $this->t('Free Stock Images'),
    ];

    $form['review_container']['media_section'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-review-section">
        <h3>' . $this->t('Media Settings') . '</h3>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Media Type:') . '</span>
          <span class="value">' . ($media_labels[$media_type] ?? $media_type) . '</span>
        </div>
      </div>',
    ];

    // Layout settings.
    $layout_labels = [
      'wide' => $this->t('Wide Layout'),
      'boxed' => $this->t('Boxed Layout'),
      'full_width' => $this->t('Full Width Layout'),
    ];

    $form['review_container']['layout_section'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-review-section">
        <h3>' . $this->t('Layout Settings') . '</h3>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Layout Type:') . '</span>
          <span class="value">' . ($layout_labels[$layout_type] ?? $layout_type) . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Container Width:') . '</span>
          <span class="value">' . $container_width . 'px</span>
        </div>
      </div>',
    ];

    // Typography settings.
    $form['review_container']['typography_section'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-review-section">
        <h3>' . $this->t('Typography Settings') . '</h3>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Font Family:') . '</span>
          <span class="value">' . ucwords(str_replace('_', ' ', $font_family)) . '</span>
        </div>
        <div class="ds-review-item">
          <span class="label">' . $this->t('Base Font Size:') . '</span>
          <span class="value">' . $base_font_size . 'px</span>
        </div>
      </div>',
    ];

    // Important note.
    $form['review_container']['note'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-review-note">
        <strong>' . $this->t('Important:') . '</strong> ' .
        $this->t('Clicking "Complete Installation" will create all selected content (pages, services, projects, testimonials, press releases), views, menus, and install required modules. This process may take a few moments.') . '
      </div>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['back'] = [
      '#type' => 'submit',
      '#value' => $this->t('Back'),
      '#submit' => ['::backSubmit'],
      '#limit_validation_errors' => [],
    ];

    $form['actions']['install'] = [
      '#type' => 'submit',
      '#value' => $this->t('Complete Installation'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Get required modules and template data.
    $required_modules = $this->state->get('dreamsteps.required_modules', []);
    $template_data = $this->state->get('dreamsteps.template_data', []);

    // Check if all required modules are available.
    $missing_modules = [];
    $modules_to_install = [];

    foreach ($required_modules as $module_key) {
      // Skip if already enabled.
      if ($this->moduleHandler->moduleExists($module_key)) {
        continue;
      }

      // Check if module is available.
      $available_modules = $this->moduleExtensionList->getList();
      if (isset($available_modules[$module_key])) {
        $modules_to_install[] = $module_key;
      }
      else {
        $missing_modules[] = $module_key;
      }
    }

    // If there are missing modules, show error and stop.
    if (!empty($missing_modules)) {
      $module_info_list = [];
      if (!empty($template_data['required_modules'])) {
        foreach ($missing_modules as $module_key) {
          if (isset($template_data['required_modules'][$module_key])) {
            $module_data = $template_data['required_modules'][$module_key];
            $label = $module_data['label'] ?? $module_key;
            $composer = $module_data['composer'] ?? 'drupal/' . $module_key;
            $module_info_list[] = $label . ' (<code>composer require ' . $composer . '</code>)';
          }
          else {
            $module_info_list[] = $module_key;
          }
        }
      }

      $this->messenger()->addError($this->t('The following required modules are missing and must be installed first:'));
      $this->messenger()->addError([
        '#markup' => '<ul><li>' . implode('</li><li>', $module_info_list) . '</li></ul>',
      ]);
      $this->messenger()->addWarning($this->t('Please install the missing modules using Composer, then try again.'));
      return;
    }

    // Initialize batch operations.
    $operations = [];

    // Step 1: Install modules if needed.
    if (!empty($modules_to_install)) {
      $operations[] = [
        [BatchOperations::class, 'installModules'],
        [$modules_to_install],
      ];
    }

    // Step 2: Create content types.
    if (!empty($template_data['content_types'])) {
      foreach ($template_data['content_types'] as $type_key => $type_info) {
        $operations[] = [
          [BatchOperations::class, 'createContentType'],
          [$type_key, $type_info],
        ];
      }
    }

    // Step 3: Create taxonomy vocabularies and terms.
    if (!empty($template_data['taxonomy'])) {
      foreach ($template_data['taxonomy'] as $vocab_key => $vocab_info) {
        $operations[] = [
          [BatchOperations::class, 'createTaxonomy'],
          [$vocab_key, $vocab_info],
        ];
      }
    }

    // Step 4: Create menus.
    if (!empty($template_data['menus'])) {
      foreach ($template_data['menus'] as $menu_key => $menu_data) {
        $operations[] = [
          [BatchOperations::class, 'createMenu'],
          [$menu_key, $menu_data],
        ];
      }
    }

    // Step 5: Create content.
    if (!empty($template_data['content'])) {
      foreach ($template_data['content'] as $content_type => $items) {
        foreach ($items as $item_key => $item_data) {
          $operations[] = [
            [BatchOperations::class, 'createContent'],
            [$content_type, $item_key, $item_data],
          ];
        }
      }
    }

    // Step 6: Create views.
    if (!empty($template_data['views'])) {
      foreach ($template_data['views'] as $view_key => $view_info) {
        $operations[] = [
          [BatchOperations::class, 'createView'],
          [$view_key, $view_info],
        ];
      }
    }

    // Setup batch.
    $batch = [
      'title' => $this->t('Installing dreamSteps Template'),
      'operations' => $operations,
      'finished' => [BatchOperations::class, 'finished'],
      'error_message' => $this->t('The installation process encountered an error.'),
      'progress_message' => $this->t('Completed @current of @total steps.'),
    ];

    // Initialize batch - batch_set is a global Drupal function.
    \batch_set($batch);

    // Redirect will be set in batchFinished().
  }

  /**
   * Back button submit handler.
   */
  public function backSubmit(array &$form, FormStateInterface $form_state) {
    $form_state->setRedirect('dreamsteps_installer.installation_step_layout_configuration');
  }



  /**
   * Load template data by category and template ID.
   *
   * @param string $category
   *   The template category.
   * @param string $template_id
   *   The template ID.
   *
   * @return array
   *   The template data array.
   */
  protected function loadTemplateData(string $category, string $template_id): array {
    $module_path = \Drupal::service('extension.list.module')->getPath('dreamsteps_installer');

    // Check if SDC (Single Directory Components) support is available.
    $has_sdc_support = \Drupal::hasService('plugin.manager.sdc');
    $template_file = $has_sdc_support ? 'templates-sdc.json' : 'templates.json';

    $json_file = \Drupal::root() . '/' . $module_path . '/templates/' . $template_file;

    if (file_exists($json_file)) {
      $json_content = file_get_contents($json_file);
      $data = json_decode($json_content, TRUE);

      if (isset($data['categories'][$category]['templates'][$template_id])) {
        return $data['categories'][$category]['templates'][$template_id];
      }
    }

    return [
      'label' => $template_id,
      'description' => '',
      'pages' => [],
      'menus' => [],
      'required_modules' => [],
    ];
  }

}
