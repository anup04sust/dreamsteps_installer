<?php

declare(strict_types=1);

namespace Drupal\dreamsteps_installer\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Hook implementations for dreamSteps Installer module.
 */
final class DreamstepsInstallerHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    switch ($route_name) {
      case 'help.page.dreamsteps_installer':
        $output = '<h3>' . $this->t('About') . '</h3>';
        $output .= '<p>' . $this->t('The dreamSteps Installer provides a multi-step installation wizard for setting up the dreamSteps theme with templates, content, and media.') . '</p>';
        return $output;
    }
    return NULL;
  }

  /**
   * Implements hook_page_attachments().
   */
  #[Hook('page_attachments')]
  public function pageAttachments(array &$attachments): void {
    // Attach library to all installer routes and the appearance page.
    $route_name = \Drupal::routeMatch()->getRouteName();

    if ($route_name === 'system.themes_page' || str_starts_with($route_name ?? '', 'dreamsteps_installer.')) {
      $attachments['#attached']['library'][] = 'dreamsteps_installer/installation-wizard';
    }
  }

  /**
   * Implements hook_preprocess_html().
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(array &$variables): void {
    // Add body classes for installer pages.
    $route_name = \Drupal::routeMatch()->getRouteName();

    if (str_starts_with($route_name ?? '', 'dreamsteps_installer.')) {
      // Add general installer class.
      $variables['attributes']['class'][] = 'dreamsteps-installer-page';

      // Add specific route class.
      $route_class = str_replace('.', '-', $route_name ?? '');
      $variables['attributes']['class'][] = $route_class;

      // Add step-specific classes.
      $step_map = [
        'dreamsteps_installer.installation_wizard' => 'installer-start',
        'dreamsteps_installer.installation_step_template_selection' => 'installer-step-1',
        'dreamsteps_installer.installation_step_content_creation' => 'installer-step-2',
        'dreamsteps_installer.installation_step_media_import' => 'installer-step-3',
        'dreamsteps_installer.installation_step_layout_configuration' => 'installer-step-4',
        'dreamsteps_installer.installation_step_review_install' => 'installer-step-5',
      ];

      if (isset($step_map[$route_name])) {
        $variables['attributes']['class'][] = $step_map[$route_name];
      }
    }
  }

  /**
   * Implements hook_themes_installed().
   */
  #[Hook('themes_installed')]
  public function themesInstalled(array $themes): void {
    // Check if dreamsteps theme was just installed.
    if (in_array('dreamsteps', $themes)) {
      // Store a flag to redirect on next page load.
      \Drupal::state()->set('dreamsteps_installer.redirect_to_wizard', TRUE);

      // Add a message to inform the user.
      \Drupal::messenger()->addStatus(
        $this->t('dreamSteps theme installed successfully! You will be redirected to the installation wizard.')
      );
    }
  }

  /**
   * Implements hook_page_top().
   */
  #[Hook('page_top')]
  public function pageTop(array &$page_top): void {
    // Check if we need to redirect to the installation wizard.
    $should_redirect = \Drupal::state()->get('dreamsteps_installer.redirect_to_wizard', FALSE);

    if ($should_redirect) {
      // Clear the flag first to prevent redirect loops.
      \Drupal::state()->delete('dreamsteps_installer.redirect_to_wizard');

      // Get the current route to avoid redirecting if already on installer pages.
      $route_name = \Drupal::routeMatch()->getRouteName();

      if (!str_starts_with($route_name ?? '', 'dreamsteps_installer.')) {
        // Redirect to the installation wizard.
        $response = new \Symfony\Component\HttpFoundation\RedirectResponse(
          \Drupal\Core\Url::fromRoute('dreamsteps_installer.installation_wizard')->toString()
        );
        $response->send();
        exit;
      }
    }
  }

}
