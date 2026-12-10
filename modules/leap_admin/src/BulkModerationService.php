<?php

declare(strict_types=1);

namespace Drupal\leap_admin;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\content_moderation\ModerationInformationInterface;
use Drupal\content_moderation\StateTransitionValidationInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\node\NodeInterface;
use Psr\Log\LoggerInterface;

/**
 * Moves nodes to a new moderation state across all translations.
 *
 * Every transition is checked against the node's own workflow and the user's
 * transition permissions, the same rules the node edit form enforces.
 */
final class BulkModerationService {

  /**
   * The module logger channel.
   */
  private readonly LoggerInterface $logger;

  /**
   * Constructs a new BulkModerationService.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Language\LanguageManagerInterface $languageManager
   *   The language manager.
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user proxy.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The datetime service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   * @param \Drupal\content_moderation\ModerationInformationInterface $moderationInformation
   *   The moderation information service.
   * @param \Drupal\content_moderation\StateTransitionValidationInterface $transitionValidation
   *   The state transition validation service.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly LanguageManagerInterface $languageManager,
    private readonly AccountProxyInterface $currentUser,
    private readonly TimeInterface $time,
    LoggerChannelFactoryInterface $logger_factory,
    private readonly ModerationInformationInterface $moderationInformation,
    private readonly StateTransitionValidationInterface $transitionValidation,
  ) {
    $this->logger = $logger_factory->get('leap_admin');
  }

  /**
   * Moves the latest revision of every translation to a new state.
   *
   * Nothing is saved unless the current user may make the transition on
   * every translation.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node to transition.
   * @param string $state
   *   The target moderation state (e.g., 'published', 'archived').
   *
   * @return \Drupal\node\NodeInterface|null
   *   The last saved translation, or NULL if the transition was refused.
   */
  public function transitionNode(NodeInterface $node, string $state): ?NodeInterface {
    $revisions = $this->getLatestTranslations($node);

    foreach ($revisions as $revision) {
      if (!$this->canTransition($revision, $state, $this->currentUser)) {
        $this->logger->notice('Refused moving node @nid (@langcode) to @state.', [
          '@nid' => $node->id(),
          '@langcode' => $revision->language()->getId(),
          '@state' => $state,
        ]);
        return NULL;
      }
    }

    $updated_node = NULL;
    foreach ($revisions as $revision) {
      $revision->set('moderation_state', $state);
      $revision->setRevisionCreationTime($this->time->getRequestTime());
      $revision->setRevisionLogMessage('Bulk operation moved this content to ' . $state . '.');
      $revision->setRevisionUserId((int) $this->currentUser->id());
      $revision->setRevisionTranslationAffected(TRUE);
      $revision->save();
      $updated_node = $revision;
    }

    return $updated_node;
  }

  /**
   * Checks whether an account may move every translation to a state.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node to check.
   * @param string $state
   *   The target moderation state.
   * @param \Drupal\Core\Session\AccountInterface|null $account
   *   The account to check, or NULL for the current user.
   *
   * @return bool
   *   TRUE if the transition is allowed on every translation.
   */
  public function isTransitionAllowed(NodeInterface $node, string $state, ?AccountInterface $account = NULL): bool {
    $account ??= $this->currentUser;
    foreach ($this->getLatestTranslations($node) as $revision) {
      if (!$this->canTransition($revision, $state, $account)) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * Checks one revision against its workflow and the account's permissions.
   *
   * @param \Drupal\node\NodeInterface $revision
   *   The revision to check.
   * @param string $state
   *   The target moderation state.
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The account making the change.
   *
   * @return bool
   *   TRUE if the transition is allowed.
   */
  private function canTransition(NodeInterface $revision, string $state, AccountInterface $account): bool {
    $workflow = $this->moderationInformation->getWorkflowForEntity($revision);
    if (!$workflow || !$workflow->getTypePlugin()->hasState($state)) {
      return FALSE;
    }

    $original_state = $this->moderationInformation->getOriginalState($revision);
    if (!$original_state->canTransitionTo($state)) {
      return FALSE;
    }

    return $this->transitionValidation->isTransitionValid(
      $workflow,
      $original_state,
      $workflow->getTypePlugin()->getState($state),
      $account,
      $revision,
    );
  }

  /**
   * Loads the latest revision of each translation the node has.
   *
   * The site's current language comes first.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node.
   *
   * @return \Drupal\node\NodeInterface[]
   *   The latest revision of each translation.
   */
  private function getLatestTranslations(NodeInterface $node): array {
    /** @var \Drupal\Core\Entity\RevisionableStorageInterface $storage */
    $storage = $this->entityTypeManager->getStorage('node');
    /** @var \Drupal\node\NodeInterface|null $latest */
    $latest = $storage->loadRevision($storage->getLatestRevisionId($node->id()));
    $latest ??= $node;

    $current = $this->languageManager->getCurrentLanguage()->getId();
    $langcodes = array_keys($latest->getTranslationLanguages());
    usort($langcodes, fn(string $a, string $b): int => ($b === $current) <=> ($a === $current));

    $revisions = [];
    foreach ($langcodes as $langcode) {
      $revisions[] = $latest->getTranslation($langcode);
    }
    return $revisions;
  }

}
