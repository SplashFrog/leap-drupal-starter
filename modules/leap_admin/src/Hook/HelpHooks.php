<?php

declare(strict_types=1);

namespace Drupal\leap_admin\Hook;

use Drupal\Component\Utility\Html;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Help hook implementations for Leap Starter - Admin.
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
    if ($route_name !== 'help.page.leap_admin') {
      return '';
    }

    $module_path = $this->moduleExtensionList->getPath('leap_admin');
    $command = "drush recipe $module_path/recipes/leap_admin";

    $output = '<h3>' . $this->t('About') . '</h3>';
    $output .= '<p>' . $this->t('The Splash Frog Administrative Enhancements module provides custom actions and core UI logic. When the accompanying recipe is installed, it provides improved Views for Content and Media management.') . '</p>';
    $output .= '<h3>' . $this->t('Installation Instructions') . '</h3>';
    $output .= '<p>' . $this->t('To install the enhanced Views and Pathauto patterns, you must run the following Drush command from your project root:') . '</p>';
    $output .= '<pre><code>' . Html::escape($command) . '</code></pre>';
    $output .= '<h3>' . $this->t('Bulk Moderation Service') . '</h3>';
    $output .= '<p>' . $this->t('Developers can use the <code>leap_admin.bulk_moderation</code> service to safely transition entities between moderation states across all translations.') . '</p>';
    $output .= '<h4>' . $this->t('Example Usage:') . '</h4>';
    $output .= '<pre><code>';
    $output .= "/** @var \\Drupal\\leap_admin\\BulkModerationService \$moderation_service */\n";
    $output .= "\$moderation_service = \\Drupal::service('leap_admin.bulk_moderation');\n";
    $output .= "\$updated_entity = \$moderation_service->transitionNode(\$node, 'archived');\n";
    $output .= '</code></pre>';
    $output .= '<h3>' . $this->t('Action Plugins') . '</h3>';
    $output .= '<p>' . $this->t('This module provides strictly-typed PHP 8 action plugins for bulk archiving and publishing nodes. These can be utilized in Views bulk operations.') . '</p>';

    return $output;
  }

}
