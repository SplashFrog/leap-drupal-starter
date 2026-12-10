<?php

declare(strict_types=1);

namespace Drupal\Tests\leap_admin\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\Tests\content_moderation\Traits\ContentModerationTestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that the bulk moderation actions respect transition permissions.
 */
#[Group('leap_admin')]
#[RunTestsInSeparateProcesses]
final class BulkModerationAccessTest extends KernelTestBase {

  use ContentModerationTestTrait;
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
    'user',
    'workflows',
  ];

  /**
   * A draft page.
   */
  private NodeInterface $node;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('node');
    $this->installEntitySchema('user');
    $this->installEntitySchema('content_moderation_state');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['content_moderation', 'filter', 'node']);

    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    $workflow = $this->createEditorialWorkflow();
    $workflow->getTypePlugin()->addEntityTypeAndBundle('node', 'page');
    $workflow->save();

    // Take user 1 so the test users below are not the super user.
    $this->createUser();

    $this->node = Node::create([
      'type' => 'page',
      'title' => 'Draft page',
      'moderation_state' => 'draft',
    ]);
    $this->node->save();
  }

  /**
   * An editor without the publish transition cannot publish in bulk.
   */
  public function testEditorCannotPublish(): void {
    $this->setCurrentUser($this->createUser([
      'access content',
      'edit any page content',
      'use editorial transition create_new_draft',
    ]));

    $action = $this->container->get('plugin.manager.action')->createInstance('leap_node_publish_action');
    $this->assertFalse($action->access($this->node));

    $action->execute($this->node);
    $this->assertSame('draft', $this->reloadNode()->get('moderation_state')->value);
  }

  /**
   * A publisher can publish a draft in bulk, as the default revision.
   */
  public function testPublisherCanPublish(): void {
    $this->setCurrentUser($this->createUser([
      'access content',
      'edit any page content',
      'use editorial transition publish',
    ]));

    $action = $this->container->get('plugin.manager.action')->createInstance('leap_node_publish_action');
    $this->assertTrue($action->access($this->node));

    $action->execute($this->node);
    $node = $this->reloadNode();
    $this->assertSame('published', $node->get('moderation_state')->value);
    $this->assertTrue($node->isPublished());
    $this->assertTrue($node->isDefaultRevision());
  }

  /**
   * Archiving a draft is not a transition in the editorial workflow.
   */
  public function testInvalidTransitionIsRefused(): void {
    $this->setCurrentUser($this->createUser([
      'access content',
      'edit any page content',
      'use editorial transition create_new_draft',
      'use editorial transition archive',
    ]));

    $action = $this->container->get('plugin.manager.action')->createInstance('leap_node_archive_action');
    $this->assertFalse($action->access($this->node));
  }

  /**
   * Loads the latest revision of the test node.
   */
  private function reloadNode(): NodeInterface {
    $storage = $this->container->get('entity_type.manager')->getStorage('node');
    return $storage->loadRevision($storage->getLatestRevisionId($this->node->id()));
  }

}
