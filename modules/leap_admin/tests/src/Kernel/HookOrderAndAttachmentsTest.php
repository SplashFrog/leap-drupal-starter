<?php

declare(strict_types=1);

namespace Drupal\Tests\leap_admin\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

/**
 * Tests leap_admin hook ordering, route removal, and conditional Gin CSS.
 */
#[Group('leap_admin')]
#[RunTestsInSeparateProcesses]
final class HookOrderAndAttachmentsTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'content_moderation',
    'field',
    'filter',
    'leap_admin',
    'node',
    'system',
    'text',
    'toolbar',
    'user',
    'views',
    'workflows',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('content_moderation_state');
    $this->installConfig(['system', 'toolbar', 'content_moderation']);
  }

  /**
   * Page attachments hook runs last (replacing module_set_weight).
   */
  public function testPageAttachmentsHookRunsLast(): void {
    $modules = [];
    $this->container->get('module_handler')->invokeAllWith(
      'page_attachments',
      static function (callable $hook, string $module) use (&$modules): void {
        $modules[] = $module;
      },
    );

    // Core's system module sorts alphabetically after leap_admin, so leap_admin
    // appearing last proves #[Hook(order: Order::Last)] took effect without
    // module_set_weight().
    $this->assertContains('system', $modules);
    $this->assertSame('leap_admin', end($modules));
  }

  /**
   * AdminRouteSubscriber removes the moderated content route without weight.
   */
  public function testModeratedContentRouteRemoved(): void {
    $this->container->get('router.builder')->rebuild();

    $this->expectException(RouteNotFoundException::class);
    $this->container->get('router.route_provider')->getRouteByName('content_moderation.admin_moderated_content');
  }

  /**
   * Gin toolbar CSS is not attached when gin_toolbar is not enabled.
   */
  public function testGinToolbarCssNotAttachedWithoutGinToolbar(): void {
    // Take user 1, then switch to an authenticated user with toolbar access.
    $this->createUser();
    $this->setCurrentUser($this->createUser(['access toolbar']));

    $attachments = [];
    $this->container->get('module_handler')->invoke('leap_admin', 'page_attachments', [&$attachments]);

    $this->assertArrayNotHasKey('#attached', $attachments);
  }

}
