<?php

declare(strict_types=1);

namespace Drupal\leap_blocks\Hook;

use Drupal\Component\Utility\Html;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Help hook implementations for Leap Starter - Block Utilities.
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
    if ($route_name !== 'help.page.leap_blocks') {
      return '';
    }

    $module_path = $this->moduleExtensionList->getPath('leap_blocks');
    $command = "drush recipe $module_path/recipes/leap_block_general";

    $output = '<h3>' . $this->t('About') . '</h3>';
    $output .= '<p>' . $this->t('The Block Utilities module provides the <code>leap_blocks.options_builder</code> service, designed to easily extract field values from an entity and format them into CSS-friendly arrays. This is especially useful for passing options to Twig templates or Single Directory Components (SDCs).') . '</p>';
    $output .= '<h3>' . $this->t('Installation Instructions') . '</h3>';
    $output .= '<p>' . $this->t('To install the pre-configured General block type, you may optionally run the following Drush command from your project root:') . '</p>';
    $output .= '<pre><code>' . Html::escape($command) . '</code></pre>';
    $output .= '<h3>' . $this->t('How to Use') . '</h3>';
    $output .= '<p>' . $this->t('In your theme or module preprocess hook, call the service, pass a mapping of variable names to field names, and invoke <code>buildOptions()</code>.') . '</p>';
    $output .= '<h4>' . $this->t('Example Usage:') . '</h4>';
    $output .= '<pre><code>';
    $output .= "/** @var \\Drupal\\leap_blocks\\OptionsBuilderService \$builder */\n";
    $output .= "\$builder = \\Drupal::service('leap_blocks.options_builder');\n\n";
    $output .= "// Define which fields to extract.\n";
    $output .= "\$builder->setFieldList([\n";
    $output .= "  'bg_color' => 'field_background_color',\n";
    $output .= "  'alignment' => 'field_text_alignment',\n";
    $output .= "]);\n\n";
    $output .= "// Generate the array (automatically converts underscores to dashes).\n";
    $output .= "\$variables['theme_options'] = \$builder->buildOptions(\$block);\n";
    $output .= '</code></pre>';
    $output .= '<p>' . $this->t('The resulting <code>theme_options</code> array can then be passed directly into an SDC as props or used as class names in your Twig templates.') . '</p>';

    return $output;
  }

}
