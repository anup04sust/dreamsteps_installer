<?php

namespace Drupal\dreamsteps_installer\Form;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Drupal\dreamsteps_installer\Service\TemplateModuleInstaller;
use Drupal\dreamsteps_installer\WizardStepsTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides Step 2: Pages, Menus & Blocks form for dreamSteps installation.
 */
class ContentCreationForm extends FormBase {

  use WizardStepsTrait;

  /**
   * Constructs a ContentCreationForm object.
   *
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\dreamsteps_installer\Service\TemplateModuleInstaller $moduleInstaller
   *   The template module installer service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler service.
   * @param \Drupal\Core\Extension\ModuleExtensionList $moduleExtensionList
   *   The module extension list service.
   */
  public function __construct(
    private readonly StateInterface $state,
    private readonly TemplateModuleInstaller $moduleInstaller,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('state'),
      $container->get('dreamsteps_installer.template_module_installer'),
      $container->get('module_handler'),
      $container->get('extension.list.module')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'dreamsteps_content_creation_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Disable form caching to ensure fresh state data.
    $form_state->disableCache();

    $form = $this->wrapInContainer($form);

    $form['logo'] = $this->getWizardHeader();
    $form['steps'] = $this->getStepIndicator(2);

    // Get selected template from Step 1.
    $selected_category = $this->state->get('dreamsteps.selected_category', 'none');
    $selected_template = $this->state->get('dreamsteps.selected_template', 'base_theme');

    // Load template data from JSON.
    $template_data = $this->loadTemplateData($selected_category, $selected_template);

    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-wizard-header">
        <h2>' . $this->t('Step 2: Select Content & Configuration') . '</h2>
        <p>' . $this->t('Select content types, pages, menus, and taxonomies to create for: <strong>@template</strong>', [
          '@template' => $template_data['label'] ?? $selected_template,
        ]) . '</p>
      </div>',
    ];

    // Create tabs container.
    $form['content_tabs'] = [
      '#type' => 'vertical_tabs',
      '#default_tab' => 'edit-content-types-tab',
      '#prefix' => '<div class="ds-wizard-tabs">',
      '#suffix' => '</div>',
    ];

    // Tab 1: Content Types - Check which exist in system.
    if (!empty($template_data['content_types'])) {
      $form['content_types_tab'] = [
        '#type' => 'details',
        '#title' => $this->t('Content Types'),
        '#group' => 'content_tabs',
      ];

      $form['content_types_tab']['description'] = [
        '#type' => 'markup',
        '#markup' => '<p class="ds-wizard-section-description">' . $this->t('Select content types to create. Existing content types are read-only.') . '</p>',
      ];

      $form['content_types_tab']['content_types'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['content-types-list']],
      ];

      foreach ($template_data['content_types'] as $type_key => $type_info) {
        $type_label = $type_info['label'] ?? ucfirst($type_key);

        // Check if content type exists in system.
        $type_exists = \Drupal::entityTypeManager()
          ->getStorage('node_type')
          ->load($type_key);

        $status_markup = $type_exists
          ? ['#markup' => '<span style="color: #28a745;"> (Existing - Read Only)</span>']
          : ['#markup' => '<span style="color: #0d6efd;"> (New)</span>'];

        $form['content_types_tab']['content_types'][$type_key] = [
          '#type' => 'checkbox',
          '#title' => $type_label,
          '#suffix' => \Drupal::service('renderer')->render($status_markup),
          '#default_value' => TRUE,
          '#disabled' => $type_exists ? TRUE : FALSE,
        ];
      }
    }

    // Tab 2: Page Content - List page titles.
    if (!empty($template_data['content']['page'])) {
      $form['page_content_tab'] = [
        '#type' => 'details',
        '#title' => $this->t('Page Content'),
        '#group' => 'content_tabs',
      ];

      $form['page_content_tab']['description'] = [
        '#type' => 'markup',
        '#markup' => '<p class="ds-wizard-section-description">' . $this->t('Select pages to create:') . '</p>',
      ];

      $pages_options = [];
      $pages_default = [];
      foreach ($template_data['content']['page'] as $page_key => $page_info) {
        $is_front = !empty($page_info['is_front']) ? ' <em>(Homepage)</em>' : '';
        $pages_options[$page_key] = $page_info['title'] . $is_front;
        $pages_default[] = $page_key; // All selected by default.
      }

      $form['page_content_tab']['pages'] = [
        '#type' => 'checkboxes',
        '#options' => $pages_options,
        '#default_value' => $pages_default,
      ];
    }

    // Tab 3: Menus and Items.
    if (!empty($template_data['menus'])) {
      $form['menus_tab'] = [
        '#type' => 'details',
        '#title' => $this->t('Menus and Items'),
        '#group' => 'content_tabs',
      ];

      $form['menus_tab']['description'] = [
        '#type' => 'markup',
        '#markup' => '<p class="ds-wizard-section-description">' . $this->t('Select menu items to create:') . '</p>',
      ];

      foreach ($template_data['menus'] as $menu_type => $menu_data) {
        if (!empty($menu_data) && is_array($menu_data)) {
          // Handle new menu structure with title and items.
          $menu_items = $menu_data['items'] ?? $menu_data;
          $menu_title = $menu_data['title'] ?? ucfirst(str_replace('_', ' ', $menu_type));

          if (!empty($menu_items) && is_array($menu_items)) {
            $menu_options = [];
            $menu_default = [];
            foreach ($menu_items as $item_key => $menu_item) {
              // Handle both string format and object format with title/link/weight.
              $menu_item_title = is_array($menu_item) ? ($menu_item['title'] ?? '') : $menu_item;

              if (!empty($menu_item_title)) {
                $menu_options[$item_key] = $menu_item_title;
                $menu_default[] = $item_key; // All selected by default.
              }
            }

            if (!empty($menu_options)) {
              $form['menus_tab']['menu_' . $menu_type] = [
                '#type' => 'checkboxes',
                '#title' => $menu_title,
                '#options' => $menu_options,
                '#default_value' => $menu_default,
              ];
            }
          }
        }
      }
    }

    // Tab 4: Taxonomy - Vocabularies and Terms.
    if (!empty($template_data['taxonomy'])) {
      $form['taxonomy_tab'] = [
        '#type' => 'details',
        '#title' => $this->t('Taxonomy'),
        '#group' => 'content_tabs',
      ];

      $form['taxonomy_tab']['description'] = [
        '#type' => 'markup',
        '#markup' => '<p class="ds-wizard-section-description">' . $this->t('Select taxonomy terms to create. Existing terms are read-only.') . '</p>',
      ];

      foreach ($template_data['taxonomy'] as $vocab_key => $vocab_info) {
        $vocab_label = $vocab_info['label'] ?? ucfirst($vocab_key);

        // Check if vocabulary exists in system.
        $vocab_exists = \Drupal::entityTypeManager()
          ->getStorage('taxonomy_vocabulary')
          ->load($vocab_key);

        $vocab_status_markup = $vocab_exists
          ? ['#markup' => ' <span style="color: #28a745;">(Existing)</span>']
          : ['#markup' => ' <span style="color: #0d6efd;">(New)</span>'];

        if (!empty($vocab_info['terms']) && is_array($vocab_info['terms'])) {
          // Create a container for this vocabulary's terms.
          $form['taxonomy_tab']['vocab_' . $vocab_key] = [
            '#type' => 'fieldset',
            '#title' => $vocab_label,
            '#suffix' => \Drupal::service('renderer')->render($vocab_status_markup),
          ];

          foreach ($vocab_info['terms'] as $term_key => $term_info) {
            $term_name = is_array($term_info) ? ($term_info['name'] ?? '') : $term_info;
            $term_desc = is_array($term_info) && !empty($term_info['description']) ? $term_info['description'] : '';

            if (!empty($term_name)) {
              // Check if this specific term exists in the vocabulary.
              $term_exists = FALSE;
              if ($vocab_exists) {
                $terms = \Drupal::entityTypeManager()
                  ->getStorage('taxonomy_term')
                  ->loadByProperties([
                    'vid' => $vocab_key,
                    'name' => $term_name,
                  ]);
                $term_exists = !empty($terms);
              }

              $term_suffix = '';
              if ($term_exists) {
                $status_element = ['#markup' => ' <span style="color: #28a745;">(Existing - Read Only)</span>'];
                $term_suffix .= \Drupal::service('renderer')->render($status_element);
              }
              if (!empty($term_desc)) {
                $desc_element = ['#markup' => ' - <small>' . $term_desc . '</small>'];
                $term_suffix .= \Drupal::service('renderer')->render($desc_element);
              }

              $form['taxonomy_tab']['vocab_' . $vocab_key]['term_' . $vocab_key . '_' . $term_key] = [
                '#type' => 'checkbox',
                '#title' => $term_name,
                '#suffix' => $term_suffix,
                '#default_value' => TRUE,
                '#disabled' => $term_exists ? TRUE : FALSE,
              ];
            }
          }
        }
      }
    }

    // Tab 5: Required modules.
    if (!empty($template_data['required_modules'])) {
      $module_options = [];
      $modules_to_install = [];

      foreach ($template_data['required_modules'] as $module_key => $module_info) {
        $status = '';
        $module_label = $module_info['label'] ?? ucfirst(str_replace('_', ' ', $module_key));
        $module_type = $module_info['type'] ?? 'contrib';
        $composer_package = '';

        // Build composer command based on module type.
        if ($module_type === 'core') {
          $composer_package = '<br/><small style="color: #6b7280;">Core module - Already available</small>';
        }
        elseif (!empty($module_info['composer'])) {
          $composer_command = 'composer require ' . $module_info['composer'];
          $code_id = 'composer-cmd-' . $module_key;

          $composer_package = '<br/><div style="position: relative; margin-top: 8px; margin-bottom: 4px;">
            <pre id="' . $code_id . '" style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 8px 45px 8px 12px; margin: 0; font-family: monospace; font-size: 13px; color: #212529; overflow-x: auto; white-space: pre;">' . htmlspecialchars($composer_command) . '</pre>
            <button type="button" onclick="copyToClipboard(\'' . $code_id . '\', this)" style="position: absolute; top: 6px; right: 6px; background: #ffffff; border: 1px solid #ced4da; border-radius: 3px; padding: 4px 8px; font-size: 11px; cursor: pointer; color: #495057; transition: all 0.2s; display: flex; align-items: center; gap: 4px;" onmouseover="this.style.background=\'#e9ecef\'" onmouseout="this.style.background=\'#ffffff\'">
              <svg class="copy-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
              </svg>
              <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
              <span class="copy-text">Copy</span>
            </button>
          </div>';
        }
        else {
          $composer_command = 'composer require drupal/' . $module_key;
          $code_id = 'composer-cmd-' . $module_key;

          $composer_package = '<br/><div style="position: relative; margin-top: 8px; margin-bottom: 4px;">
            <pre id="' . $code_id . '" style="background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 4px; padding: 8px 45px 8px 12px; margin: 0; font-family: monospace; font-size: 13px; color: #212529; overflow-x: auto; white-space: pre;">' . htmlspecialchars($composer_command) . '</pre>
            <button type="button" onclick="copyToClipboard(\'' . $code_id . '\', this)" style="position: absolute; top: 6px; right: 6px; background: #ffffff; border: 1px solid #ced4da; border-radius: 3px; padding: 4px 8px; font-size: 11px; cursor: pointer; color: #495057; transition: all 0.2s; display: flex; align-items: center; gap: 4px;" onmouseover="this.style.background=\'#e9ecef\'" onmouseout="this.style.background=\'#ffffff\'">
              <svg class="copy-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
              </svg>
              <svg class="check-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                <polyline points="20 6 9 17 4 12"></polyline>
              </svg>
              <span class="copy-text">Copy</span>
            </button>
          </div>';
        }

        // Add description if available.
        if (!empty($module_info['description'])) {
          $composer_package .= '<small style="color: #9ca3af; font-style: italic; display: block; margin-top: 4px;">' . $module_info['description'] . '</small>';
        }

        // Check if module is enabled.
        if ($this->moduleHandler->moduleExists($module_key)) {
          $status = ' <span style="color: #28a745;">(Enabled)</span>';
        }
        // Check if module is available but not enabled.
        else {
          $available_modules = $this->moduleExtensionList->getList();

          if (isset($available_modules[$module_key])) {
            $status = ' <span style="color: #ffc107;">(Available - Will be installed)</span>';
            $modules_to_install[] = $module_key;
          }
          else {
            $status = ' <span style="color: #dc3545;">(Missing - Requires installation)</span>';
            $modules_to_install[] = $module_key;
          }
        }

        $module_options[$module_key] = '<strong>' . $module_label . '</strong>' . $status . $composer_package;
      }

      $form['modules_tab'] = [
        '#type' => 'details',
        '#title' => $this->t('Required Modules'),
        '#group' => 'content_tabs',
      ];

      $form['modules_tab']['description'] = [
        '#type' => 'markup',
        '#markup' => '<p class="ds-wizard-section-description">' . $this->t('The following modules are required. Already enabled modules are unchecked. Missing modules can be installed using the composer command shown.') . '</p>',
      ];

      $form['modules_tab']['required_modules'] = [
        '#type' => 'checkboxes',
        '#options' => $module_options,
        '#default_value' => $modules_to_install,
        '#disabled' => TRUE,
      ];

      // Attach clipboard copy JavaScript library.
      $form['#attached']['library'][] = 'dreamsteps_installer/clipboard-copy';
    }

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['back'] = [
      '#type' => 'submit',
      '#value' => $this->t('Back'),
      '#submit' => ['::backSubmit'],
      '#limit_validation_errors' => [],
    ];

    $form['actions']['next'] = [
      '#type' => 'submit',
      '#value' => $this->t('Next: Media Import'),
      '#button_type' => 'primary',
    ];

    // Add cache context to ensure form rebuilds when state changes.
    $form['#cache'] = [
      'max-age' => 0,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Get selected template from Step 1.
    $selected_category = $this->state->get('dreamsteps.selected_category', 'none');
    $selected_template = $this->state->get('dreamsteps.selected_template', 'base_theme');

    // Load template data.
    $template_data = $this->loadTemplateData($selected_category, $selected_template);

    // Get user selections from checkboxes.
    $values = $form_state->getValues();

    // Filter selected content types (individual checkboxes).
    $selected_content_types = [];
    if (!empty($template_data['content_types'])) {
      foreach ($template_data['content_types'] as $type_key => $type_info) {
        // Check if this content type checkbox is checked.
        if (!empty($values[$type_key])) {
          $selected_content_types[$type_key] = $type_info;
        }
      }
    }

    // Filter selected pages.
    $selected_pages = [];
    if (!empty($values['pages'])) {
      foreach (array_filter($values['pages']) as $page_key) {
        if (!empty($template_data['content']['page'][$page_key])) {
          $selected_pages[$page_key] = $template_data['content']['page'][$page_key];
        }
      }
    }

    // Filter selected menu items.
    $selected_menus = [];
    foreach ($values as $key => $value) {
      if (strpos($key, 'menu_') === 0 && is_array($value)) {
        $menu_type = substr($key, 5); // Remove 'menu_' prefix.
        if (!empty($template_data['menus'][$menu_type])) {
          $menu_data = $template_data['menus'][$menu_type];
          $menu_items = $menu_data['items'] ?? $menu_data;
          $selected_items = [];

          foreach (array_filter($value) as $item_key) {
            if (!empty($menu_items[$item_key])) {
              $selected_items[$item_key] = $menu_items[$item_key];
            }
          }

          if (!empty($selected_items)) {
            if (isset($menu_data['title'])) {
              $selected_menus[$menu_type] = [
                'title' => $menu_data['title'],
                'items' => $selected_items,
              ];
            }
            else {
              $selected_menus[$menu_type] = $selected_items;
            }
          }
        }
      }
    }

    // Filter selected taxonomy vocabularies and terms (individual checkboxes).
    $selected_taxonomy = [];
    if (!empty($template_data['taxonomy'])) {
      foreach ($template_data['taxonomy'] as $vocab_key => $vocab_info) {
        $selected_terms = [];

        // Collect selected terms for this vocabulary.
        if (!empty($vocab_info['terms']) && is_array($vocab_info['terms'])) {
          foreach ($vocab_info['terms'] as $term_key => $term_info) {
            $term_checkbox_key = 'term_' . $vocab_key . '_' . $term_key;
            // Check if this term checkbox is checked.
            if (!empty($values[$term_checkbox_key])) {
              $selected_terms[$term_key] = $term_info;
            }
          }
        }

        // Add vocabulary with selected terms if any terms were selected.
        if (!empty($selected_terms)) {
          $selected_taxonomy[$vocab_key] = $vocab_info;
          $selected_taxonomy[$vocab_key]['terms'] = $selected_terms;
        }
      }
    }

    // Store filtered template data with user selections.
    $filtered_template_data = $template_data;
    $filtered_template_data['content_types'] = $selected_content_types;
    $filtered_template_data['content']['page'] = $selected_pages;
    $filtered_template_data['menus'] = $selected_menus;
    $filtered_template_data['taxonomy'] = $selected_taxonomy;

    $this->state->set('dreamsteps.template_data', $filtered_template_data);

    // Store only modules that need installation (filter out already enabled).
    $modules_to_install = [];
    if (!empty($template_data['required_modules'])) {
      foreach ($template_data['required_modules'] as $module_key => $module_info) {
        // Only add module if it's not already enabled.
        if (!$this->moduleHandler->moduleExists($module_key)) {
          $modules_to_install[] = $module_key;
        }
      }
      $this->state->set('dreamsteps.required_modules', $modules_to_install);
    }

    // Count selected items for confirmation message.
    $counts = [
      'content_types' => count($selected_content_types),
      'pages' => count($selected_pages),
      'menus' => count($selected_menus),
      'taxonomies' => count($selected_taxonomy),
    ];

    $this->messenger()->addStatus($this->t('Selected: @types content types, @pages pages, @menus menus, @taxonomies taxonomies.', [
      '@types' => $counts['content_types'],
      '@pages' => $counts['pages'],
      '@menus' => $counts['menus'],
      '@taxonomies' => $counts['taxonomies'],
    ]));

    $form_state->setRedirect('dreamsteps_installer.installation_step_media_import');
  }

  /**
   * Back button submit handler.
   */
  public function backSubmit(array &$form, FormStateInterface $form_state) {
    $form_state->setRedirect('dreamsteps_installer.installation_step_template_selection');
  }

  /**
   * Load template data from JSON file.
   *
   * @param string $category
   *   The template category.
   * @param string $template
   *   The template machine name.
   *
   * @return array
   *   The template data including pages, menus, and required modules.
   */
  protected function loadTemplateData(string $category, string $template): array {
    $module_path = \Drupal::service('extension.list.module')->getPath('dreamsteps_installer');

    // Check if SDC (Single Directory Components) support is available.
    $has_sdc_support = \Drupal::hasService('plugin.manager.sdc');
    $template_file = $has_sdc_support ? 'templates-sdc.json' : 'templates.json';

    $json_file = \Drupal::root() . '/' . $module_path . '/templates/' . $template_file;

    if (file_exists($json_file)) {
      $json_content = file_get_contents($json_file);
      $data = json_decode($json_content, TRUE);

      if (isset($data['categories'][$category]['templates'][$template])) {
        return $data['categories'][$category]['templates'][$template];
      }
    }

    return [
      'label' => $template,
      'description' => '',
      'pages' => [],
      'menus' => [],
      'required_modules' => [],
    ];
  }

}
