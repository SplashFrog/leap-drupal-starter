<?php

declare(strict_types=1);

namespace Drupal\Tests\leap_content\Kernel;

use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Entity\LayoutBuilderEntityViewDisplay;
use Drupal\layout_builder\Field\LayoutSectionItemList;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\Tests\content_moderation\Traits\ContentModerationTestTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests recursive publishing of draft inline blocks without drupal_static().
 */
#[Group('leap_content')]
#[RunTestsInSeparateProcesses]
final class RecursivePublishingTest extends KernelTestBase {

  use ContentModerationTestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'block',
    'block_content',
    'content_moderation',
    'contextual',
    'entity_reference_revisions',
    'field',
    'file',
    'filter',
    'layout_builder',
    'layout_discovery',
    'leap_content',
    'node',
    'paragraphs',
    'system',
    'text',
    'user',
    'workflows',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('block_content');
    $this->installEntitySchema('content_moderation_state');
    $this->installEntitySchema('file');
    $this->installEntitySchema('node');
    $this->installEntitySchema('paragraph');
    $this->installEntitySchema('user');
    $this->installSchema('node', ['node_access']);
    $this->installSchema('layout_builder', ['inline_block_usage']);
    $this->installConfig(['content_moderation', 'filter', 'node']);

    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    BlockContentType::create(['id' => 'basic', 'label' => 'Basic'])->save();

    $display = LayoutBuilderEntityViewDisplay::create([
      'targetEntityType' => 'node',
      'bundle' => 'page',
      'mode' => 'default',
      'status' => TRUE,
    ]);
    $display->enableLayoutBuilder()->setOverridable()->save();

    $workflow = $this->createEditorialWorkflow();
    $this->addEntityTypeAndBundleToWorkflow($workflow, 'node', 'page');
  }

  /**
   * Draft inline blocks stay non-default until their host node is published.
   *
   * Also verifies the per-request cache guard prevents duplicate work on the
   * same entity revision, does not block a newer revision in the same request,
   * and clears on reset().
   */
  public function testRecursivePublishingAndPerRequestCache(): void {
    $block_storage = $this->container->get('entity_type.manager')->getStorage('block_content');

    // Create a published block and a published node already using an override
    // layout so later revisions update the same block without duplicating it.
    $block = BlockContent::create([
      'type' => 'basic',
      'info' => 'Original block',
      'reusable' => FALSE,
    ]);
    $block->save();

    $node = Node::create([
      'type' => 'page',
      'title' => 'Landing',
      'moderation_state' => 'published',
      OverridesSectionStorage::FIELD_NAME => $this->buildInlineBlockSection((int) $block->getRevisionId()),
    ]);
    $node->save();

    // Load the actual inline block attached to the node (Layout Builder
    // duplicates blocks when creating an override from default storage).
    $layout = $node->get(OverridesSectionStorage::FIELD_NAME);
    $this->assertInstanceOf(LayoutSectionItemList::class, $layout);
    $attached_rev_id = $layout->getSections()[0]
      ->getComponent('component-uuid')
      ->get('configuration')['block_revision_id'];
    $block = $block_storage->loadRevision($attached_rev_id);
    $this->assertInstanceOf(BlockContent::class, $block);

    // Create a newer non-default draft revision of that inline block.
    $draft_block = $this->createNonDefaultBlockRevision($block, 'Draft v2');
    $this->assertFalse($draft_block->isDefaultRevision());

    // Save a draft revision of the node pointing to the draft block revision.
    $node->setNewRevision(TRUE);
    $node->isDefaultRevision(FALSE);
    $node->set('moderation_state', 'draft');
    $node->set(OverridesSectionStorage::FIELD_NAME, $this->buildInlineBlockSection((int) $draft_block->getRevisionId()));
    $node->save();

    // Draft node save must NOT promote the draft block.
    $block_storage->resetCache();
    $reloaded = $block_storage->loadRevision($draft_block->getRevisionId());
    $this->assertNotNull($reloaded);
    $this->assertFalse($reloaded->isDefaultRevision());

    // Publish the node: hook_entity_update promotes the draft inline block.
    $node->setNewRevision(TRUE);
    $node->isDefaultRevision(TRUE);
    $node->set('moderation_state', 'published');
    $node->save();

    $block_storage->resetCache();
    $reloaded = $block_storage->loadRevision($draft_block->getRevisionId());
    $this->assertNotNull($reloaded);
    $this->assertTrue($reloaded->isDefaultRevision());

    // Verify per-request guard: re-running with the SAME node revision key
    // skips processing even if the layout points to a new draft block revision.
    $guarded_draft = $this->createNonDefaultBlockRevision($block, 'Draft v3');
    $node->set(OverridesSectionStorage::FIELD_NAME, $this->buildInlineBlockSection((int) $guarded_draft->getRevisionId()));

    /** @var \Drupal\leap_content\Service\RecursivePublishingService $service */
    $service = $this->container->get('leap_content.recursive_publishing');
    $service->handleRecursivePublishing($node);

    $block_storage->resetCache();
    $reloaded_guarded = $block_storage->loadRevision($guarded_draft->getRevisionId());
    $this->assertNotNull($reloaded_guarded);
    $this->assertFalse($reloaded_guarded->isDefaultRevision(), 'Same revision key is skipped within the same request.');

    // Verify reset() clears the per-request guard.
    $service->reset();
    $service->handleRecursivePublishing($node);

    $block_storage->resetCache();
    $reloaded_guarded = $block_storage->loadRevision($guarded_draft->getRevisionId());
    $this->assertNotNull($reloaded_guarded);
    $this->assertTrue($reloaded_guarded->isDefaultRevision(), 'Calling reset() allows re-processing in a fresh request cycle.');

    // Verify a NEW revision of the same node in the same request is processed
    // without needing reset().
    $next_draft = $this->createNonDefaultBlockRevision($block, 'Draft v4');
    $node->setNewRevision(TRUE);
    $node->isDefaultRevision(TRUE);
    $node->set('moderation_state', 'published');
    $node->set(OverridesSectionStorage::FIELD_NAME, $this->buildInlineBlockSection((int) $next_draft->getRevisionId()));
    $node->save();

    $block_storage->resetCache();
    $reloaded_next = $block_storage->loadRevision($next_draft->getRevisionId());
    $this->assertNotNull($reloaded_next);
    $this->assertTrue($reloaded_next->isDefaultRevision(), 'A newer node revision in the same request is promoted without reset().');
  }

  /**
   * Saves a non-default revision of a block_content entity.
   */
  private function createNonDefaultBlockRevision(BlockContent $block, string $info): BlockContent {
    $block->setNewRevision(TRUE);
    $block->isDefaultRevision(FALSE);
    $block->setInfo($info);
    $block->save();
    return $block;
  }

  /**
   * Builds a one-column section referencing an inline block revision.
   */
  private function buildInlineBlockSection(int $block_revision_id): Section {
    return new Section('layout_onecol', [], [
      'component-uuid' => new SectionComponent('component-uuid', 'content', [
        'id' => 'inline_block:basic',
        'label' => 'Inline block',
        'label_display' => FALSE,
        'provider' => 'layout_builder',
        'block_revision_id' => $block_revision_id,
      ]),
    ]);
  }

}
