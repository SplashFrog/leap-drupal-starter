<?php

declare(strict_types=1);

namespace Drupal\leap_users\Hook;

use Drupal\Component\Utility\Html;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Help hook implementations for Leap Starter - Users.
 */
final class HelpHooks {

  use StringTranslationTrait;

  /**
   * Constructs a HelpHooks object.
   *
   * @param \Drupal\Core\Extension\ModuleExtensionList $moduleExtensionList
   *   The module extension list service.
   */
  public function __construct(
    private readonly ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): string {
    if ($route_name !== 'help.page.leap_users') {
      return '';
    }

    $module_path = $this->moduleExtensionList->getPath('leap_users');
    $command = "drush recipe $module_path/recipes/leap_users";

    $output = '<h3>' . $this->t('About') . '</h3>';
    $output .= '<p>' . $this->t('This module serves as a helper to discover the Splash Frog User Accounts recipe. The recipe installs basic configuration for user accounts, including First Name and Last Name fields.') . '</p>';
    $output .= '<h3>' . $this->t('Installation Instructions') . '</h3>';
    $output .= '<p>' . $this->t('To install the pre-configured user fields, you must run the following Drush command from your project root:') . '</p>';
    $output .= '<pre><code>' . Html::escape($command) . '</code></pre>';

    return $output;
  }

}
