<?php

declare(strict_types=1);

namespace Drupal\Tests\leap_lb_smartstyles\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Event\SectionComponentBuildRenderArrayEvent;
use Drupal\layout_builder\LayoutBuilderEvents;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder_styles\Entity\LayoutBuilderStyle;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that block styles reach the block wrapper and the smart buckets.
 */
#[Group('leap_lb_smartstyles')]
#[RunTestsInSeparateProcesses]
final class BlockStylesRenderTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'block',
    'block_content',
    'contextual',
    'layout_builder',
    'layout_builder_styles',
    'layout_discovery',
    'leap_lb_smartstyles',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('block_content');
    LayoutBuilderStyle::create([
      'id' => 'block__text__center',
      'label' => 'Center',
      'classes' => "text-center\nmx-auto",
      'type' => 'component',
      'hide_classes_in_preview' => FALSE,
    ])->save();
    LayoutBuilderStyle::create([
      'id' => 'block__bg__dark',
      'label' => 'Dark',
      'classes' => 'bg-dark',
      'type' => 'component',
      'hide_classes_in_preview' => TRUE,
    ])->save();
  }

  /**
   * Classes go on the wrapper and into buckets, with cache tags.
   */
  public function testRender(): void {
    $event = $this->dispatch(FALSE);
    $build = $event->getBuild();

    $this->assertSame(['text-center', 'mx-auto', 'bg-dark'], $build['#attributes']['class']);
    $this->assertSame([
      'text' => ['text-center', 'mx-auto'],
      'bg' => ['bg-dark'],
    ], $build['#smartstyles_block_classes']);
    $this->assertContains('config:layout_builder_styles.style.block__text__center', $event->getCacheableMetadata()->getCacheTags());
  }

  /**
   * Styles set to hide in preview are left out of both places.
   */
  public function testPreview(): void {
    $build = $this->dispatch(TRUE)->getBuild();

    $this->assertSame(['text-center', 'mx-auto'], $build['#attributes']['class']);
    $this->assertSame(['text' => ['text-center', 'mx-auto']], $build['#smartstyles_block_classes']);
  }

  /**
   * Builds a component with both styles and dispatches the render event.
   */
  private function dispatch(bool $in_preview): SectionComponentBuildRenderArrayEvent {
    $component = new SectionComponent('test-uuid', 'content', [
      'id' => 'system_powered_by_block',
      'label_display' => FALSE,
    ]);
    $component->set('layout_builder_styles_style', ['block__text__center', 'block__bg__dark']);

    $event = new SectionComponentBuildRenderArrayEvent($component, [], $in_preview);
    $this->container->get('event_dispatcher')->dispatch($event, LayoutBuilderEvents::SECTION_COMPONENT_BUILD_RENDER_ARRAY);
    return $event;
  }

}
