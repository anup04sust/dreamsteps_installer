<?php

namespace Drupal\dreamsteps_installer\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Drupal\dreamsteps_installer\WizardStepsTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides Step 3: Media Import form for dreamSteps installation.
 */
class MediaImportForm extends FormBase {

  use WizardStepsTrait;

  /**
   * Constructs a MediaImportForm object.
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
    return 'dreamsteps_media_import_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = $this->wrapInContainer($form);

    $form['logo'] = $this->getWizardHeader();
    $form['steps'] = $this->getStepIndicator(3);

    $form['header'] = [
      '#type' => 'markup',
      '#markup' => '<div class="ds-wizard-header">
        <h2>' . $this->t('Step 3: Media Import') . '</h2>
        <p>' . $this->t('Choose how to handle media assets for your selected template.') . '</p>
      </div>',
    ];

    $form['media_type'] = [
      '#type' => 'radios',
      '#title' => $this->t('Media Source'),
      '#description' => $this->t('Select the type of images to use for your website.'),
      '#options' => [
        'placeholder' => $this->t('Use placeholder images'),
        'ai_generated' => $this->t('Use relevant AI generated images'),
        'stock_images' => $this->t('Use free stock images'),
      ],
      '#default_value' => $this->state->get('dreamsteps.media_type', 'placeholder'),
      '#required' => TRUE,
    ];

    $form['placeholder_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['media-info-container']],
      '#states' => [
        'visible' => [
          ':input[name="media_type"]' => ['value' => 'placeholder'],
        ],
      ],
    ];

    $form['placeholder_info']['content'] = [
      '#type' => 'markup',
      '#markup' => '<div class="media-info">
        <h3>' . $this->t('Placeholder Images') . '</h3>
        <p>' . $this->t('Simple colored placeholders will be used. You can replace them with your own images later.') . '</p>
        <ul>
          <li>' . $this->t('Fast and lightweight') . '</li>
          <li>' . $this->t('No external dependencies') . '</li>
          <li>' . $this->t('Easy to replace later') . '</li>
        </ul>
      </div>',
    ];

    $form['ai_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['media-info-container']],
      '#states' => [
        'visible' => [
          ':input[name="media_type"]' => ['value' => 'ai_generated'],
        ],
      ],
    ];

    $form['ai_info']['content'] = [
      '#type' => 'markup',
      '#markup' => '<div class="media-info">
        <h3>' . $this->t('AI Generated Images') . '</h3>
        <p>' . $this->t('Relevant images will be generated using AI based on your template context.') . '</p>
        <ul>
          <li>' . $this->t('Context-aware content') . '</li>
          <li>' . $this->t('Unique images') . '</li>
          <li>' . $this->t('May take longer to generate') . '</li>
        </ul>
      </div>',
    ];

    $form['stock_info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['media-info-container']],
      '#states' => [
        'visible' => [
          ':input[name="media_type"]' => ['value' => 'stock_images'],
        ],
      ],
    ];

    $form['stock_info']['content'] = [
      '#type' => 'markup',
      '#markup' => '<div class="media-info">
        <h3>' . $this->t('Free Stock Images') . '</h3>
        <p>' . $this->t('High-quality free stock photos from sources like Unsplash will be used.') . '</p>
        <ul>
          <li>' . $this->t('Professional quality') . '</li>
          <li>' . $this->t('Royalty-free') . '</li>
          <li>' . $this->t('Curated for your template') . '</li>
        </ul>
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
      '#value' => $this->t('Next: Layout & Typography'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Save media type selection to state.
    $media_type = $form_state->getValue('media_type');
    $this->state->set('dreamsteps.media_type', $media_type);

    $this->messenger()->addStatus($this->t('Media import settings saved: @type', [
      '@type' => $form_state->getValue('media_type'),
    ]));
    $form_state->setRedirect('dreamsteps_installer.installation_step_layout_configuration');
  }

  /**
   * Back button submit handler.
   */
  public function backSubmit(array &$form, FormStateInterface $form_state) {
    $form_state->setRedirect('dreamsteps_installer.installation_step_content_creation');
  }

}
