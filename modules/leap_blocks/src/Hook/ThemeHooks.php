<?php

declare(strict_types=1);

namespace Drupal\leap_blocks\Hook;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Theme preprocess hook implementations for Leap Starter - Block Utilities.
 */
final class ThemeHooks {

  /**
   * Implements hook_preprocess_HOOK() for field templates.
   *
   * Extracts the parent entity's ID and injects it into the field variables so
   * templates can generate unique DOM IDs tied to the parent block or entity.
   */
  #[Hook('preprocess_field')]
  public function preprocessField(array &$variables): void {
    if (isset($variables['entity_id'])) {
      return;
    }

    $entity = $variables['element']['#object'] ?? NULL;
    if ($entity instanceof EntityInterface) {
      $variables['entity_id'] = $entity->id();
    }
  }

}
