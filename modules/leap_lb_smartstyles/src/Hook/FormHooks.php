<?php

declare(strict_types=1);

namespace Drupal\leap_lb_smartstyles\Hook;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\OrderAfter;
use Drupal\leap_lb_smartstyles\SmartStylesManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Form hook implementations for Leap Starter - Layout Builder Smart Styles.
 */
final class FormHooks {

  /**
   * Constructs a FormHooks object.
   *
   * @param \Drupal\leap_lb_smartstyles\SmartStylesManager $smartStylesManager
   *   The Smart Styles manager service.
   */
  public function __construct(
    #[Autowire(service: 'leap_lb_smartstyles.manager')]
    private readonly SmartStylesManager $smartStylesManager,
  ) {}

  /**
   * Implements hook_form_alter().
   *
   * Intercepts Layout Builder block configuration forms to reorganize the
   * style fields into vertical tabs based on machine name bucketing.
   */
  #[Hook('form_alter', order: new OrderAfter(['layout_builder_styles']))]
  public function formAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if (in_array($form_id, ['layout_builder_add_block', 'layout_builder_update_block'], TRUE)) {
      $this->smartStylesManager->reorganizeStylesForm($form);
    }
  }

}
