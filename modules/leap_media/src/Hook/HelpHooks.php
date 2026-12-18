<?php

declare(strict_types=1);

namespace Drupal\leap_media\Hook;

use Drupal\Component\Utility\Html;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Help hook implementations for Leap Starter - Media Types.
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
    if ($route_name !== 'help.page.leap_media') {
      return '';
    }

    $module_path = $this->moduleExtensionList->getPath('leap_media');
    $command = "drush recipe $module_path/recipes/leap_media";

    $output = '<h3>' . $this->t('About') . '</h3>';
    $output .= '<p>' . $this->t('This module serves as a helper to discover the Splash Frog Media Types recipe. The recipe itself installs and configures standard media types (Audio, Document, Image, Video, Remote Video) and their associated fields.') . '</p>';
    $output .= '<h3>' . $this->t('Installation Instructions') . '</h3>';
    $output .= '<p>' . $this->t('To install the pre-configured media types, you must run the following Drush command from your project root:') . '</p>';
    $output .= '<pre><code>' . Html::escape($command) . '</code></pre>';

    return $output;
  }

}
