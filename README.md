# Splash Frog - LEAP Starter

LEAP Starter is a collection of modules, services, and Drupal configuration
recipes that scaffold a scalable Drupal 11 and 12 site. It pairs core site
administration and media foundations with optional Layout Builder modules for
sites using Layout Builder and Paragraphs.

For a full description of the package, visit the
[project page](https://github.com/SplashFrog/leap-drupal-starter).

To submit bug reports and feature suggestions, or to track changes, visit the
[issue queue](https://github.com/SplashFrog/leap-drupal-starter/issues).


## Table of contents

- Requirements
- Installation
- Recipe order
- Starter modules
- Upgrading from 2.x
- Development and tests
- Maintainers


## Requirements

- Drupal core `^11.3 || ^12` and PHP 8.3 or later
- [Layout Builder Styles](https://www.drupal.org/project/layout_builder_styles)
  (`^2.0`)
- [Pathauto](https://www.drupal.org/project/pathauto) (`^1.12`)
- [Paragraphs](https://www.drupal.org/project/paragraphs) (`^1.17`)
- Core modules: `content_moderation`, `layout_builder`, `media`,
  `media_library`, `workflows`

### Contrib modules the recipes need

Composer installs only `layout_builder_styles`, `pathauto`, and `paragraphs`.
Some recipes turn on additional contrib modules, so require them before
applying those recipes:

- `leap_admin`: `better_exposed_filters`, `moderated_content_bulk_publish`
- `leap_content`: `layout_builder_restrictions`,
  `moderated_content_bulk_publish`, `scheduler` (with
  `scheduler_content_moderation_integration`), `simple_sitemap`
- `leap_media`: `crop`, `focal_point`, `media_entity_download`, `scheduler`,
  `simple_sitemap`

On Drupal 12, applying `leap_content` or `leap_block_general` also requires
`drupal/text_with_summary` for the `body` field storages.

```bash
composer require drupal/better_exposed_filters \
  drupal/layout_builder_restrictions drupal/moderated_content_bulk_publish \
  drupal/scheduler drupal/scheduler_content_moderation_integration \
  drupal/simple_sitemap drupal/crop drupal/focal_point \
  drupal/media_entity_download
```


## Installation

Apply only the recipes your site needs. Each recipe installs its own
submodule, so no separate `drush en` step is needed.

```bash
composer require splashfrog/leap-starter:^3.0
drush recipe modules/contrib/leap-starter/modules/leap_admin/recipes/leap_admin
```


## Recipe order

Apply the bundled recipes in this order so cross-recipe fields and workflows
resolve cleanly:

1. `leap_media`:
   `modules/contrib/leap-starter/modules/leap_media/recipes/leap_media`
2. `leap_admin`:
   `modules/contrib/leap-starter/modules/leap_admin/recipes/leap_admin`
3. `leap_users` (Layout Builder sites; depends on `field_displayname` from
   `leap_admin`):
   `modules/contrib/leap-starter/modules/leap_users/recipes/leap_users`
4. `leap_content` (Layout Builder sites; attaches `basic`, `home`, and
   `landing` to the `editorial` workflow):
   `modules/contrib/leap-starter/modules/leap_content/recipes/leap_content`
5. `leap_block_general` (Layout Builder sites):
   `modules/contrib/leap-starter/modules/leap_blocks/recipes/leap_block_general`
6. `leap_lb_smartstyles` (Layout Builder sites only):
   `modules/contrib/leap-starter/modules/leap_lb_smartstyles/recipes/leap_lb_smartstyles`

Sites that do not use Layout Builder (for example, Drupal Canvas sites) can
apply `leap_media` and `leap_admin` on their own.


## Starter modules

### General site modules

#### Administrative Enhancements (`leap_admin`)

Provides Views for Content, Media, Media Library, and People management, bulk
moderation action plugins (`leap_node_archive_action`,
`leap_node_publish_action`), the `leap_admin.bulk_moderation` service, and a
route subscriber that removes the redundant standalone Moderated Content route.
Each bulk transition follows the node's own workflow and the current user's
transition permissions across all translations.

Includes a conditional CSS fix for a Gin Toolbar bug where the toolbar tray can
render twice; the library attaches only when `gin_toolbar` is enabled, core
`navigation` is not enabled, and Gin (or a Gin subtheme) is active.

#### Media Types (`leap_media`)

Helper module and configuration recipe that scaffold the standard Media types
(Audio, Document, Image, Remote Video, and Video), their field storages, and
Media Library displays.

### Layout Builder sites

The following four submodules are intended for **Layout Builder sites** (they
remain supported and modernized for Drupal 11.3+ and 12, and are not needed on
Canvas-only sites):

#### Content Lifecycle (`leap_content` - Layout Builder sites)

Provides Basic, Home, and Landing content types configured for Layout Builder
and Content Moderation, along with `leap_content.recursive_publishing`. When a
host entity is published as the default revision, `RecursivePublishingService`
promotes any nested draft Layout Builder inline blocks and Paragraphs to their
default revisions so published pages do not display stale child revisions.

#### Block Utilities (`leap_blocks` - Layout Builder sites)

Provides the `leap_block_general` recipe (General custom block type) and the
`leap_blocks.options_builder` service (`OptionsBuilderService`), which extracts
entity field values and converts underscores to hyphens for Twig templates and
Single Directory Components (SDCs). Also exposes `entity_id` in field template
variables.

#### Layout Builder Smart Styles (`leap_lb_smartstyles` - Layout Builder sites only)

Extends Layout Builder Styles with vertical-tabbed block configuration forms
driven by `block__{group}__{name}` machine names, keeps block classes on the
block wrapper out of the box, and exposes optional Twig variables
(`layout_container`, `layout_full_width`, `layout_styles`, `smart_styles`,
`smart_styles_combined`). Its Gin Layout Builder helper CSS attaches only when
`gin_lb` is enabled.

#### User Accounts (`leap_users` - Layout Builder sites)

Helper module and configuration recipe that add First Name and Last Name fields
to user accounts and configure user form and view displays alongside the
Display Name field from `leap_admin`. Creates no roles.


## Upgrading from 2.x

Breaking changes and behavioral updates in 3.0.0:

- **Drupal compatibility:** `drupal/core` requirement updated to
  `^11.3 || ^12`.
- **Recipes install their submodule:** each recipe now lists its own module
  under `install:`, so applying a recipe also enables the module.
- **OOP hooks:** All procedural hooks across the six `.module` files moved to
  `#[Hook]` classes under `src/Hook/` with `skip_procedural_hook_scan: true`.
  Rebuild caches (`drush cr`) after upgrading; custom code must not call
  `leap_*()` hook functions directly. The internal block style submit handler
  `_leap_lb_smartstyles_layout_builder_styles_submit_block_form()` moved to
  `SmartStylesManager::submitBlockForm()`.
- **`search_api_exclude` removed from `leap_content`:** Dropped from
  `leap_content`'s `recipe.yml` and from `node.type.{basic,home,landing}`
  third-party settings (not available on Pantheon Core 2.x). Sites that still
  use `search_api_exclude` can configure it independently per content type.
- **No hardcoded `full_html` format in `leap_content`:** Body fields on Basic,
  Home, and Landing no longer require `filter.format.full_html`
  (`allowed_formats` is empty), matching Drupal core's `page_content_type`
  recipe.
- **`leap_admin` module weight removed:** `leap_admin_install()` no longer
  calls deprecated `module_set_weight('leap_admin', 1)`. Ordering now uses
  `#[Hook('page_attachments', order: Order::Last)]` and `AdminRouteSubscriber`
  priority `-200`. Existing 2.x sites keep weight `1` in `core.extension`
  harmlessly or can reset it to `0`.
- **Conditional Gin CSS:** `leap_admin`'s Gin toolbar CSS attaches only when
  `gin_toolbar` is enabled (without core `navigation`) and Gin is the active or
  admin theme. `leap_lb_smartstyles`'s Gin LB CSS attaches only when `gin_lb`
  is enabled.
- **`SmartStylesManager` constructor:** Removed the unused
  `ConfigFactoryInterface` second constructor argument.
- **`leap_blocks` dependency cleanup:** Removed the unused
  `paragraphs:paragraphs` dependency from `leap_blocks.info.yml`.
- **Per-request cache in `RecursivePublishingService`:** Replaced deprecated
  `drupal_static()` with a service property and `ResetInterface`
  (`kernel.reset`).
- **Recipe compatibility for Drupal 11.5+:** `leap_content` ships
  `field.storage.node.body` and `leap_block_general` ships
  `field.storage.block_content.body`; `leap_admin` creates the `editorial`
  workflow without pre-binding `node.type.{basic,home,landing}` and uses
  `?views.view.moderated_content` with `setStatus: false` instead of deprecated
  `simple_config_update`.


## Development and tests

Place a git clone of this repository at `web/modules/contrib/leap-starter` in a
Drupal site with `drupal/core-dev` installed, then run the checks from the
project root:

### Kernel tests

```bash
SIMPLETEST_DB=mysql://db:db@db/db SIMPLETEST_BASE_URL=http://localhost \
  vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/contrib/leap-starter/modules
```

### PHPStan

```bash
vendor/bin/phpstan analyse \
  -c web/modules/contrib/leap-starter/phpstan.neon.dist
```

### PHPCS

```bash
cd web/modules/contrib/leap-starter && /path/to/vendor/bin/phpcs
```


## Maintainers

- Michael Palmer, [Splash Frog](https://splashfrog.io)
