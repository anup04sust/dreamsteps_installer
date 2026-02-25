<?php

declare(strict_types=1);

namespace Drupal\dreamsteps_installer\Service;

use Drupal\Core\Extension\ModuleInstallerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Psr\Log\LoggerInterface;

/**
 * Service for installing required modules for dreamSteps templates.
 */
final class TemplateModuleInstaller {

  use StringTranslationTrait;

  /**
   * Constructs a TemplateModuleInstaller object.
   *
   * @param \Drupal\Core\Extension\ModuleInstallerInterface $moduleInstaller
   *   The module installer service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler service.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger service.
   */
  public function __construct(
    private readonly ModuleInstallerInterface $moduleInstaller,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly MessengerInterface $messenger,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Install required modules for a template.
   *
   * @param array $required_modules
   *   Array of module machine names to install.
   *
   * @return bool
   *   TRUE if all modules were installed successfully, FALSE otherwise.
   */
  public function installRequiredModules(array $required_modules): bool {
    if (empty($required_modules)) {
      return TRUE;
    }

    $modules_to_install = [];

    // Filter out already installed modules.
    foreach ($required_modules as $module) {
      if (!$this->moduleHandler->moduleExists($module)) {
        $modules_to_install[] = $module;
      }
    }

    if (empty($modules_to_install)) {
      $this->messenger->addStatus($this->t('All required modules are already installed.'));
      return TRUE;
    }

    try {
      $this->moduleInstaller->install($modules_to_install);

      $this->messenger->addStatus($this->t('Successfully installed required modules: @modules', [
        '@modules' => implode(', ', $modules_to_install),
      ]));

      $this->logger->info('Installed modules for dreamSteps template: @modules', [
        '@modules' => implode(', ', $modules_to_install),
      ]);

      return TRUE;
    }
    catch (\Exception $e) {
      $this->messenger->addError($this->t('Failed to install required modules: @message', [
        '@message' => $e->getMessage(),
      ]));

      $this->logger->error('Failed to install modules for dreamSteps template: @message', [
        '@message' => $e->getMessage(),
      ]);

      return FALSE;
    }
  }

  /**
   * Get list of modules that need to be installed.
   *
   * @param array $required_modules
   *   Array of module machine names.
   *
   * @return array
   *   Array of modules that are not yet installed.
   */
  public function getModulesToInstall(array $required_modules): array {
    $modules_to_install = [];

    foreach ($required_modules as $module) {
      if (!$this->moduleHandler->moduleExists($module)) {
        $modules_to_install[] = $module;
      }
    }

    return $modules_to_install;
  }

}
