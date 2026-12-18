<?php

declare(strict_types=1);

namespace Drupal\Tests\leap_lb_smartstyles\Kernel;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\leap_lb_smartstyles\Hook\ThemeHooks;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that gin_lb_helper CSS attaches only when gin_lb is enabled.
 */
#[Group('leap_lb_smartstyles')]
#[RunTestsInSeparateProcesses]
final class GinLbLibraryAttachmentTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'block',
    'block_content',
    'contextual',
    'field',
    'filter',
    'layout_builder',
    'layout_builder_styles',
    'layout_discovery',
    'leap_lb_smartstyles',
    'node',
    'system',
    'text',
    'user',
  ];

  /**
   * A test node.
   */
  private Node $node;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('block_content');
    $this->installEntitySchema('node');
    $this->installEntitySchema('user');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'filter']);

    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    // Reserve user 1 so test accounts are non-root.
    $this->createUser();

    $this->node = Node::create([
      'type' => 'page',
      'title' => 'Styled page',
    ]);
    $this->node->save();
  }

  /**
   * The gin_lb_helper library is not attached when gin_lb is disabled.
   */
  public function testLibraryNotAttachedWithoutGinLb(): void {
    $this->setCurrentUser($this->createUser(['create and edit custom blocks']));

    $hooks = $this->buildThemeHooks(FALSE);
    $variables = [];
    $hooks->preprocessLayout($variables);

    $libraries = $variables['#attached']['library'] ?? [];
    $this->assertNotContains('leap_lb_smartstyles/gin_lb_helper', $libraries);
  }

  /**
   * The gin_lb_helper library attaches when gin_lb is enabled and permitted.
   */
  public function testLibraryAttachedWithGinLbAndPermission(): void {
    $this->setCurrentUser($this->createUser(['create and edit custom blocks']));

    $hooks = $this->buildThemeHooks(TRUE);
    $variables = [];
    $hooks->preprocessLayout($variables);

    $libraries = $variables['#attached']['library'] ?? [];
    $this->assertContains('leap_lb_smartstyles/gin_lb_helper', $libraries);
  }

  /**
   * The gin_lb_helper library is not attached without layout/block permission.
   */
  public function testLibraryNotAttachedWithoutPermission(): void {
    $this->setCurrentUser($this->createUser(['access content']));

    $hooks = $this->buildThemeHooks(TRUE);
    $variables = [];
    $hooks->preprocessLayout($variables);

    $libraries = $variables['#attached']['library'] ?? [];
    $this->assertNotContains('leap_lb_smartstyles/gin_lb_helper', $libraries);
  }

  /**
   * Builds ThemeHooks with a stubbed module handler and route match.
   */
  private function buildThemeHooks(bool $gin_lb_enabled): ThemeHooks {
    $module_handler = $this->createStub(ModuleHandlerInterface::class);
    $module_handler->method('moduleExists')
      ->willReturnCallback(static fn(string $module): bool => $module === 'gin_lb' && $gin_lb_enabled);

    $route_match = $this->createStub(RouteMatchInterface::class);
    $route_match->method('getParameter')
      ->willReturnCallback(fn(string $name): mixed => $name === 'node' ? $this->node : NULL);

    return new ThemeHooks(
      $module_handler,
      $this->container->get('current_user'),
      $route_match,
      $this->container->get('config.factory'),
      $this->container->get('theme.manager'),
      $this->container->get('leap_lb_smartstyles.manager'),
    );
  }

}
