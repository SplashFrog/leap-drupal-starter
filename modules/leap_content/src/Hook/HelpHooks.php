<?php

declare(strict_types=1);

namespace Drupal\leap_content\Hook;

use Drupal\Component\Utility\Html;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Help hook implementations for Leap Starter - Content Lifecycle.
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
    if ($route_name !== 'help.page.leap_content') {
      return '';
    }

    $module_path = $this->moduleExtensionList->getPath('leap_content');
    $command = "drush recipe $module_path/recipes/leap_content";

    $output = '<h3>' . $this->t('About') . '</h3>';
    $output .= '<p>' . $this->t('The Splash Frog Content Lifecycle module protects your site against a known Drupal Core issue where nested Layout Builder blocks and Paragraphs fail to publish when their parent entity is published from a draft state.') . '</p>';
    $output .= '<h3>' . $this->t('Installation Instructions') . '</h3>';
    $output .= '<p>' . $this->t('To install the pre-configured Basic, Home, and Landing content types (with Layout Builder and Workflow support), you must run the following Drush command from your project root:') . '</p>';
    $output .= '<pre><code>' . Html::escape($command) . '</code></pre>';
    $output .= '<h3>' . $this->t('Recursive Publishing Service') . '</h3>';
    $output .= '<p>' . $this->t('The module provides the <code>leap_content.recursive_publishing</code> service which hooks directly into the entity update cycle. No developer action is required; it automatically recursively publishes nested Draft revisions of Inline Blocks and Entity Reference Revisions (Paragraphs) whenever a host Node is fully published.') . '</p>';

    return $output;
  }

}
