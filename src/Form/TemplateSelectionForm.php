<?php

namespace Drupal\dreamsteps_installer\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\dreamsteps_installer\WizardStepsTrait;

/**
 * Provides Step 1: Template Selection form for dreamSteps installation.
 */
class TemplateSelectionForm extends FormBase {

  use WizardStepsTrait;

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * Constructs a TemplateSelectionForm object.
   *
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(StateInterface $state) {
    $this->state = $state;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('state')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'dreamsteps_template_selection_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = $this->wrapInContainer($form);

    $form['logo'] = $this->getWizardHeader();
    $form['steps'] = $this->getStepIndicator(1);

    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-wizard-header">
        <h2>' . $this->t('Step 1: Template Selection') . '</h2>
        <p>' . $this->t('Choose a template category and select a template that best fits your needs. Select "None (Base Theme)" to start with default dreamSteps styling. You can customize everything later.') . '</p>
      </div>',
    ];

    // Template categories with descriptions.
    $categories = $this->getTemplateCategories();

    $form['template_category'] = [
      '#type' => 'select',
      '#title' => $this->t('Template Category'),
      '#options' => $categories,
      '#default_value' => $this->state->get('dreamsteps.selected_category', 'none'),
      '#required' => TRUE,
      '#ajax' => [
        'callback' => '::updateTemplateOptions',
        'wrapper' => 'template-options-wrapper',
        'effect' => 'fade',
        'disable-refocus' => TRUE,
      ],
      '#limit_validation_errors' => [['template_category']],
    ];

    $selected_category = $form_state->getValue('template_category') ?? $this->state->get('dreamsteps.selected_category', 'none');

    $form['template_options'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'template-options-wrapper'],
    ];

    // Get templates for the selected category.
    $templates = $this->getTemplatesByCategory($selected_category);

    // Determine default template value
    $default_template = '';

    // Auto-select base_theme for "none" category since it's the only option
    if ($selected_category === 'none') {
      $default_template = 'base_theme';
    }
    // For other categories, only use stored template if:
    // 1. We're in the same category as stored
    // 2. The template exists in current category options
    // 3. The triggering element is not the category selector (not an AJAX category change)
    else {
      $triggering_element = $form_state->getTriggeringElement();
      $is_category_change = !empty($triggering_element['#name']) && $triggering_element['#name'] === 'template_category';

      if (!$is_category_change) {
        $stored_category = $this->state->get('dreamsteps.selected_category', 'none');
        if ($selected_category === $stored_category) {
          $stored_template = $this->state->get('dreamsteps.selected_template', '');
          if (isset($templates[$stored_template])) {
            $default_template = $stored_template;
          }
        }
      }
    }

    $form['template_options']['template'] = [
      '#type' => 'radios',
      '#title' => $this->t('Select Template'),
      '#options' => $templates,
      '#default_value' => $default_template,
      '#required' => TRUE,
      '#attributes' => [
        'class' => ['template-selector'],
      ],
    ];

    // Add template preview (optional enhancement).
    $form['template_options']['preview'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-template-preview" id="template-preview">
        <p style="text-align: center; color: #666;">' . $this->t('Select a template to see the preview.') . '</p>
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

    $form['actions']['next'] = [
      '#type' => 'submit',
      '#value' => $this->t('Next: Pages & Menus'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * AJAX callback to update template options based on category selection.
   */
  public function updateTemplateOptions(array &$form, FormStateInterface $form_state) {
    // Clear any previous template selection errors when category changes.
    $form_state->clearErrors();

    // Clear template value from form state and user input to prevent validation errors
    $form_state->unsetValue('template');
    $user_input = $form_state->getUserInput();
    if (isset($user_input['template'])) {
      unset($user_input['template']);
      $form_state->setUserInput($user_input);
    }

    // Rebuild the form to get new template options
    $form_state->setRebuild(TRUE);

    return $form['template_options'];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Skip validation if this is an AJAX request (category change).
    $triggering_element = $form_state->getTriggeringElement();
    if (!empty($triggering_element['#ajax'])) {
      return;
    }

    parent::validateForm($form, $form_state);

    $template = $form_state->getValue('template');
    $category = $form_state->getValue('template_category');

    if (empty($template)) {
      $form_state->setErrorByName('template', $this->t('Please select a template.'));
      return;
    }

    // Validate that the selected template exists in the selected category
    $templates = $this->getTemplatesByCategory($category);
    if (!isset($templates[$template])) {
      $form_state->setErrorByName('template', $this->t('The selected template is not valid for this category. Please select a template from the list.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Store the selected category and template in state.
    $category = $form_state->getValue('template_category');
    $template = $form_state->getValue('template');

    $this->state->set('dreamsteps.selected_category', $category);
    $this->state->set('dreamsteps.selected_template', $template);

    // Get and store required modules for the selected template.
    $template_metadata = $this->getTemplateMetadata($category, $template);
    $required_modules = $template_metadata['required_modules'] ?? [];

    // Extract just module keys (required_modules is now an object with module info).
    $module_keys = is_array($required_modules) ? array_keys($required_modules) : [];
    $this->state->set('dreamsteps.required_modules', $module_keys);

    // Show success message.
    $this->messenger()->addStatus($this->t('Template selection saved. Proceeding to next step.'));

    // Redirect to Step 2: Content Creation.
    $form_state->setRedirect('dreamsteps_installer.installation_step_content_creation');
  }

  /**
   * Back button submit handler.
   */
  public function backSubmit(array &$form, FormStateInterface $form_state) {
    $form_state->setRedirect('dreamsteps_installer.installation_wizard');
  }

  /**
   * Get available template categories.
   *
   * @return array
   *   An array of template categories.
   */
  protected function getTemplateCategories() {
    $categories = [];
    $data = $this->loadTemplateData();

    foreach ($data as $category_key => $category_data) {
      $categories[$category_key] = $category_data['label'] ?? ucfirst($category_key);
    }

    return $categories;
  }

  /**
   * Get templates by category.
   *
   * @param string $category
   *   The category key.
   *
   * @return array
   *   An array of templates for the given category.
   */
  protected function getTemplatesByCategory($category) {
    $templates = [];
    $data = $this->loadTemplateData();

    if (isset($data[$category]['templates'])) {
      foreach ($data[$category]['templates'] as $template_key => $template_data) {
        $templates[$template_key] = $template_data['label'] ?? ucfirst(str_replace('_', ' ', $template_key));
      }
    }

    return $templates;
  }

  /**
   * Load template data from JSON file.
   *
   * @return array
   *   The template data structure from JSON.
   */
  protected function loadTemplateData() {
    $module_path = \Drupal::service('extension.list.module')->getPath('dreamsteps_installer');

    // Check if SDC (Single Directory Components) support is available.
    $has_sdc_support = \Drupal::hasService('plugin.manager.sdc');
    $template_file = $has_sdc_support ? 'templates-sdc.json' : 'templates.json';

    $json_file = \Drupal::root() . '/' . $module_path . '/templates/' . $template_file;

    if (file_exists($json_file)) {
      $json_content = file_get_contents($json_file);
      $data = json_decode($json_content, TRUE);
      return $data['categories'] ?? [];
    }

    return [];
  }

  /**
   * Get template metadata from JSON.
   *
   * @param string $category
   *   The category key.
   * @param string $template
   *   The template key.
   *
   * @return array
   *   Template metadata including description, preview, and features.
   */
  protected function getTemplateMetadata($category, $template) {
    $data = $this->loadTemplateData();

    if (isset($data[$category]['templates'][$template])) {
      return $data[$category]['templates'][$template];
    }

    return [
      'label' => '',
      'description' => '',
      'preview' => null,
      'features' => [],
    ];
  }

}
