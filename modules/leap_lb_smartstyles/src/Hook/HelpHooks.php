<?php

declare(strict_types=1);

namespace Drupal\leap_lb_smartstyles\Hook;

use Drupal\Component\Utility\Html;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Help hook implementations for Leap Starter - Layout Builder Smart Styles.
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
    if ($route_name !== 'help.page.leap_lb_smartstyles') {
      return '';
    }

    $module_path = $this->moduleExtensionList->getPath('leap_lb_smartstyles');
    $command = "drush recipe $module_path/recipes/leap_lb_smartstyles";

    $output = '<p>' . $this->t('This module helps by extracting the various Layout Builder Styles designated for Layouts from the full default attributes.class array and puts them into the following:') . '</p>';
    $output .= '<ul>';
    $output .= '<li><strong>layout_container</strong>: ' . $this->t('A specific array that sets the classes defined for the Layout Container options (layout_container__full_width or layout_container__centered).') . '</li>';
    $output .= '<li><strong>layout_full_width</strong>: ' . $this->t('A Boolean to help determine during the twig theming whether the selected option is for a full page width or not.') . '</li>';
    $output .= '<li><strong>layout_styles</strong>: ' . $this->t('An array containing all of the rest of the defined and set Layout Styles classes.') . '</li>';
    $output .= '</ul>';
    $output .= '<h3>' . $this->t('Installation Instructions') . '</h3>';
    $output .= '<p>' . $this->t('To install the foundational spacing and alignment Layout Builder Styles, you must run the following Drush command from your project root:') . '</p>';
    $output .= '<pre><code>' . Html::escape($command) . '</code></pre>';
    $output .= '<p>' . $this->t("A simple example of rendering the arrays in twig: <code>{{ layout_styles|join(' ')|trim }}</code>") . '</p>';
    $output .= '<p>' . $this->t('This module also helps in the rendering of Layout Builder Styles fields for blocks. By following a simple pattern, you can help keep these fields organized. The pattern is:') . '</p>';
    $output .= '<p>' . $this->t('"block__{group_name}__{field_name}", where {group_name} is what you want the group label to say, and the {field_name} is the field name you desire. Use this pattern on the style group for the form organization.') . '</p>';
    $output .= '<p>' . $this->t('By using this pattern on the block options (where the CSS classes are defined), it will open up options for you in twig. Those options are:') . '</p>';
    $output .= '<p>' . $this->t('"smart_styles" - a multi-part array where the keys are the defined {group_name}. If you do not follow the pattern above, then they will be put into a "general" key.') . '</p>';
    $output .= '<p>' . $this->t('"smart_styles_combined" - a simple array of all the CSS classes that can be added where you want in the twig file.') . '</p>';
    $output .= '<p>' . $this->t('Block style classes are also added to the block wrapper, exactly as Layout Builder Styles does, so these variables are optional.') . '</p>';
    $output .= '<h3>' . $this->t('Smart Styles Manager Service') . '</h3>';
    $output .= '<p>' . $this->t('Developers can interact with the underlying bucketing and form-alter logic using the <code>leap_lb_smartstyles.manager</code> service.') . '</p>';

    return $output;
  }

}
