<?php

declare(strict_types=1);

namespace Drupal\leap_content\Hook;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\leap_content\Service\RecursivePublishingService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Entity hook implementations for Leap Starter - Content Lifecycle.
 */
final class EntityHooks {

  /**
   * Constructs an EntityHooks object.
   *
   * @param \Drupal\leap_content\Service\RecursivePublishingService $recursivePublishing
   *   The recursive publishing service.
   */
  public function __construct(
    #[Autowire(service: 'leap_content.recursive_publishing')]
    private readonly RecursivePublishingService $recursivePublishing,
  ) {}

  /**
   * Implements hook_entity_update().
   *
   * Intercepts the save cycle of an entity to evaluate if its nested
   * components need to be synchronized with its new "Published" state.
   */
  #[Hook('entity_update')]
  public function entityUpdate(EntityInterface $entity): void {
    $this->recursivePublishing->handleRecursivePublishing($entity);
  }

}
