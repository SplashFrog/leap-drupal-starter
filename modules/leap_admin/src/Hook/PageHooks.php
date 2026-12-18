<?php

declare(strict_types=1);

namespace Drupal\leap_admin\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ThemeHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\Order;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Theme\ThemeInitializationInterface;
use Drupal\Core\Theme\ThemeManagerInterface;

/**
 * Page attachment hook implementations for Leap Starter - Admin.
 */
final class PageHooks {

  /**
   * Constructs a PageHooks object.
   *
   * @param \Drupal\Core\Session\AccountProxyInterface $currentUser
   *   The current user proxy.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Theme\ThemeManagerInterface $themeManager
   *   The theme manager.
   * @param \Drupal\Core\Extension\ThemeHandlerInterface $themeHandler
   *   The theme handler.
   * @param \Drupal\Core\Theme\ThemeInitializationInterface $themeInitialization
   *   The theme initialization service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   */
  public function __construct(
    private readonly AccountProxyInterface $currentUser,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ThemeManagerInterface $themeManager,
    private readonly ThemeHandlerInterface $themeHandler,
    private readonly ThemeInitializationInterface $themeInitialization,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_page_attachments().
   *
   * Attaches a CSS fix for a Gin toolbar bug that shows the toolbar tray
   * twice, only when gin_toolbar is active and core navigation is not.
   */
  #[Hook('page_attachments', order: Order::Last)]
  public function pageAttachments(array &$attachments): void {
    if (!$this->moduleHandler->moduleExists('gin_toolbar') || $this->moduleHandler->moduleExists('navigation')) {
      return;
    }

    $attachments['#cache']['contexts'][] = 'user.permissions';
    $attachments['#cache']['contexts'][] = 'theme';
    $attachments['#cache']['tags'][] = 'config:system.theme';

    if (
      $this->currentUser->isAuthenticated()
      && $this->currentUser->hasPermission('access toolbar')
      && $this->isGinActive()
    ) {
      $attachments['#attached']['library'][] = 'leap_admin/gin_toolbar_environment_indicator';
    }
  }

  /**
   * Checks whether Gin (or a subtheme of Gin) is the active or admin theme.
   */
  private function isGinActive(): bool {
    $active_theme = $this->themeManager->getActiveTheme();
    if ($active_theme->getName() === 'gin' || array_key_exists('gin', $active_theme->getBaseThemeExtensions())) {
      return TRUE;
    }

    $admin_theme = (string) $this->configFactory->get('system.theme')->get('admin');
    if ($admin_theme === 'gin') {
      return TRUE;
    }
    if ($admin_theme !== '' && $this->themeHandler->themeExists($admin_theme)) {
      return array_key_exists('gin', $this->themeInitialization->getActiveThemeByName($admin_theme)->getBaseThemeExtensions());
    }

    return FALSE;
  }

}
