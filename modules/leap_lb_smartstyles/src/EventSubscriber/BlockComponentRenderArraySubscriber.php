<?php

declare(strict_types=1);

namespace Drupal\leap_lb_smartstyles\EventSubscriber;

use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Drupal\layout_builder_styles\EventSubscriber\BlockComponentRenderArraySubscriber as OriginalSubscriber;
use Drupal\leap_lb_smartstyles\SmartStylesManager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Adds smart style buckets to Layout Builder blocks.
 *
 * Decorates the Layout Builder Styles subscriber: the original still puts the
 * style classes on the block wrapper and adds the style cache tags. This one
 * then adds the same classes grouped by style group
 * (`#smartstyles_block_classes`) for hook_preprocess_block().
 */
final class BlockComponentRenderArraySubscriber implements EventSubscriberInterface {

  /**
   * Constructs a new BlockComponentRenderArraySubscriber object.
   *
   * @param \Drupal\layout_builder_styles\EventSubscriber\BlockComponentRenderArraySubscriber $original
   *   The Layout Builder Styles subscriber this service decorates.
   * @param \Drupal\leap_lb_smartstyles\SmartStylesManager $manager
   *   The Smart Styles manager.
   */
  public function __construct(
    private readonly OriginalSubscriber $original,
    private readonly SmartStylesManager $manager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return OriginalSubscriber::getSubscribedEvents();
  }

  /**
   * Runs the original subscriber, then adds the bucketed classes.
   *
   * @param \Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent $event
   *   The section component render event.
   */
  public function onBuildRender(SectionComponentBuildRenderArrayEvent $event): void {
    $this->original->onBuildRender($event);

    $build = $event->getBuild();
    $selected_styles = $event->getComponent()->get('layout_builder_styles_style');
    if (empty($build) || !$selected_styles) {
      return;
    }

    $selected_ids = is_array($selected_styles) ? $selected_styles : [$selected_styles];
    $build['#smartstyles_block_classes'] = $this->manager->bucketBlockStyles($selected_ids, $event->inPreview());
    $event->setBuild($build);
  }

}
