<?php

namespace Drupal\dreamsteps_installer\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Drupal\Core\Url;

/**
 * Controller for the dreamSteps installer.
 */
class InstallerController extends ControllerBase {

  /**
   * Redirects to the first step of the installation wizard.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   Redirect to step 1.
   */
  public function start() {
    $url = Url::fromRoute('dreamsteps_installer.installation_step_template_selection');
    return new RedirectResponse($url->toString());
  }

}
