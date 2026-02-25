<?php

namespace Drupal\dreamsteps_installer\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Drupal\dreamsteps_installer\WizardStepsTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides Step 4: Layout & Typography form for dreamSteps installation.
 */
class LayoutConfigurationForm extends FormBase {

  use WizardStepsTrait;

  /**
   * Constructs a LayoutConfigurationForm object.
   *
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(
    private readonly StateInterface $state,
  ) {}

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
    return 'dreamsteps_layout_configuration_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = $this->wrapInContainer($form);

    $form['logo'] = $this->getWizardHeader();
    $form['steps'] = $this->getStepIndicator(4);

    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-wizard-header">
        <h2>' . $this->t('Step 4: Layout & Typography') . '</h2>
        <p>' . $this->t('Configure layout and typography settings for your theme.') . '</p>
      </div>',
    ];

    // Create tabs container.
    $form['config_tabs'] = [
      '#type' => 'vertical_tabs',
      '#default_tab' => 'edit-layout-tab',
      '#prefix' => '<div class="ds-wizard-tabs">',
      '#suffix' => '</div>',
    ];

    // Layout Tab.
    $form['layout_tab'] = [
      '#type' => 'details',
      '#title' => $this->t('Layout Options'),
      '#group' => 'config_tabs',
    ];

    $form['layout_tab']['layout_type'] = [
      '#type' => 'radios',
      '#title' => $this->t('Layout Type'),
      '#description' => $this->t('Choose the main layout style for your website.'),
      '#options' => [
        'wide' => $this->t('Wide Layout'),
        'boxed' => $this->t('Boxed Layout'),
        'full_width' => $this->t('Full Width Layout'),
      ],
      '#default_value' => $this->state->get('dreamsteps.layout_type', 'wide'),
    ];

    $form['layout_tab']['layout_info'] = [
      '#type' => 'markup',
      '#markup' => '<div class="layout-options-info">
        <div class="layout-option-desc">
          <strong>' . $this->t('Wide Layout:') . '</strong> ' . $this->t('Content is centered with a maximum width (1200px). Best for readability.') . '
        </div>
        <div class="layout-option-desc">
          <strong>' . $this->t('Boxed Layout:') . '</strong> ' . $this->t('Entire site is contained in a centered box. Great for background patterns.') . '
        </div>
        <div class="layout-option-desc">
          <strong>' . $this->t('Full Width Layout:') . '</strong> ' . $this->t('Content spans the entire viewport. Modern and immersive.') . '
        </div>
      </div>',
    ];

    $form['layout_tab']['container_width'] = [
      '#type' => 'select',
      '#title' => $this->t('Container Width'),
      '#description' => $this->t('Maximum width for wide/boxed layouts.'),
      '#options' => [
        '1140' => $this->t('1140px (Standard)'),
        '1200' => $this->t('1200px (Wide)'),
        '1320' => $this->t('1320px (Extra Wide)'),
        '1400' => $this->t('1400px (Full HD)'),
      ],
      '#default_value' => $this->state->get('dreamsteps.container_width', '1200'),
    ];

    // Typography Tab.
    $form['typography_tab'] = [
      '#type' => 'details',
      '#title' => $this->t('Typography Settings'),
      '#group' => 'config_tabs',
    ];

    $form['typography_tab']['font_family'] = [
      '#type' => 'select',
      '#title' => $this->t('Font Family'),
      '#description' => $this->t('Choose a Google Font for your website.'),
      '#options' => $this->getGoogleFontsList(),
      '#default_value' => $this->state->get('dreamsteps.font_family', 'roboto'),
    ];

    $form['typography_tab']['base_font_size'] = [
      '#type' => 'select',
      '#title' => $this->t('Base Font Size'),
      '#description' => $this->t('Default font size for body text.'),
      '#options' => [
        '14' => '14px',
        '15' => '15px',
        '16' => '16px (Recommended)',
        '17' => '17px',
        '18' => '18px',
      ],
      '#default_value' => $this->state->get('dreamsteps.base_font_size', '16'),
    ];

    $form['typography_tab']['line_height'] = [
      '#type' => 'select',
      '#title' => $this->t('Line Height'),
      '#description' => $this->t('Spacing between lines of text.'),
      '#options' => [
        '1.4' => '1.4',
        '1.5' => '1.5',
        '1.6' => '1.6 (Recommended)',
        '1.7' => '1.7',
        '1.8' => '1.8',
      ],
      '#default_value' => $this->state->get('dreamsteps.line_height', '1.6'),
    ];

    $form['typography_tab']['headings'] = [
      '#type' => 'markup',
      '#markup' => '<h3>' . $this->t('Heading Sizes') . '</h3>',
    ];

    $headings = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
    $default_sizes = [
      'h1' => '2.5',
      'h2' => '2',
      'h3' => '1.75',
      'h4' => '1.5',
      'h5' => '1.25',
      'h6' => '1',
    ];

    foreach ($headings as $heading) {
      $form['typography_tab'][$heading . '_size'] = [
        '#type' => 'number',
        '#title' => strtoupper($heading) . ' ' . $this->t('Size'),
        '#description' => $this->t('Size in rem units (relative to base font size).'),
        '#min' => 0.5,
        '#max' => 5,
        '#step' => 0.125,
        '#default_value' => $this->state->get('dreamsteps.' . $heading . '_size', $default_sizes[$heading]),
        '#field_suffix' => 'rem',
      ];
    }

    $form['typography_tab']['heading_font_weight'] = [
      '#type' => 'select',
      '#title' => $this->t('Heading Font Weight'),
      '#description' => $this->t('Font weight for all headings.'),
      '#options' => [
        '300' => $this->t('Light (300)'),
        '400' => $this->t('Regular (400)'),
        '500' => $this->t('Medium (500)'),
        '600' => $this->t('Semi-bold (600)'),
        '700' => $this->t('Bold (700)'),
        '800' => $this->t('Extra bold (800)'),
      ],
      '#default_value' => $this->state->get('dreamsteps.heading_font_weight', '700'),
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
      '#value' => $this->t('Next: Review & Install'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Save layout settings.
    $this->state->set('dreamsteps.layout_type', $form_state->getValue('layout_type'));
    $this->state->set('dreamsteps.container_width', $form_state->getValue('container_width'));

    // Save typography settings.
    $this->state->set('dreamsteps.font_family', $form_state->getValue('font_family'));
    $this->state->set('dreamsteps.base_font_size', $form_state->getValue('base_font_size'));
    $this->state->set('dreamsteps.line_height', $form_state->getValue('line_height'));
    $this->state->set('dreamsteps.heading_font_weight', $form_state->getValue('heading_font_weight'));

    // Save heading sizes.
    $headings = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];
    foreach ($headings as $heading) {
      $this->state->set('dreamsteps.' . $heading . '_size', $form_state->getValue($heading . '_size'));
    }

    $this->messenger()->addStatus($this->t('Layout and typography settings saved.'));
    $form_state->setRedirect('dreamsteps_installer.installation_step_review_install');
  }

  /**
   * Get list of popular Google Fonts.
   *
   * @return array
   *   Array of Google Fonts.
   */
  protected function getGoogleFontsList(): array {
    return [
      'roboto' => 'Roboto',
      'open_sans' => 'Open Sans',
      'lato' => 'Lato',
      'montserrat' => 'Montserrat',
      'poppins' => 'Poppins',
      'raleway' => 'Raleway',
      'nunito' => 'Nunito',
      'inter' => 'Inter',
      'playfair_display' => 'Playfair Display',
      'merriweather' => 'Merriweather',
      'source_sans_pro' => 'Source Sans Pro',
      'ubuntu' => 'Ubuntu',
      'work_sans' => 'Work Sans',
      'pt_sans' => 'PT Sans',
      'oswald' => 'Oswald',
      'bitter' => 'Bitter',
      'quicksand' => 'Quicksand',
      'rubik' => 'Rubik',
      'mulish' => 'Mulish',
      'dm_sans' => 'DM Sans',
    ];
  }

  /**
   * Back button submit handler.
   */
  public function backSubmit(array &$form, FormStateInterface $form_state) {
    $form_state->setRedirect('dreamsteps_installer.installation_step_media_import');
  }

}
