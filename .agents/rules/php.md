---
trigger: glob
description: "PHP coding standards (PSR-12 with 4 spaces), Mago checks, WordPress security and compatibility, and plugin model/controller conventions."
globs: "**/CurtainCall/**/*.php, **/views/**/*.php, **/CurtainCallWP.php, **/functions.php, **/functions-dev.php, **/composer.json, **/mago.toml"
paths:
  - "CurtainCall/**/*.php"
  - "views/**/*.php"
  - "CurtainCallWP.php"
  - "functions.php"
  - "functions-dev.php"
  - "composer.json"
  - "mago.toml"
---

# PHP & WordPress backend rules

## Style & formatting

- Follow **PSR-12** with **4 spaces** for indentation — never tabs. Do not use WordPress's tab-indented PHP coding style.
- Start every PHP file with `declare(strict_types=1);`.
- Don't hand-format PHP. Run Mago from the repo root (`composer format`, `composer lint`, `composer analyze`, `composer guard`) or via `./scripts/mago.sh`.
- Keep WordPress PHP compatibility in mind: target **PHP 8.3+** (matching `composer.json` and WordPress's
  recommended baseline), use `#[Override]` on overriding methods, and test against current PHP versions.

## Architecture & conventions

- **Controllers (`CurtainCall/Controllers/`)**: handle hooks, enqueues, metaboxes, settings, templates, and REST routes. Keep classes `final` and register hooks centrally in `CurtainCall/CurtainCall.php`.
- **Models (`CurtainCall/Models/`)**: extend `CurtainCallPost` and use the relationship traits (`HasCastAndCrew`, `HasProductions`) and `CurtainCallPivot` rather than scattering raw SQL across views or controllers.
- **DTOs (`CurtainCall/Data/`)**: use `CastCrewData`, `ProductionData`, and `ImageData` when shaping payloads for REST responses or localized JS data.
- **Views (`views/`)**: render with `View::make('admin/foo.php', $data)->render()` or resolve paths with `View::path('frontend/foo.php')`. Guard every template file with `if (!defined('ABSPATH') || !defined('CCWP_PLUGIN_PATH')) { die; }`.
- **Meta keys**: use leading-underscore prefixes defined on the models (`_ccwp_production_*` and `_ccwp_cast_crew_*`). Keep `InitController::register*Meta()`, the model's `$ccwp_meta` array, and the metabox save handlers in sync.
- **Options**: whenever you add a plugin setting in `SettingsController`, also add it to `Deactivator::run()` (`unregister_setting`) and `Uninstaller::run()` (`delete_option`).

## WordPress best practices & security

- **Escape on output**: `esc_html()`, `esc_attr()`, `esc_url()`, `esc_html_e()`, `wp_kses_post()`.
- **Sanitize on input**: `sanitize_text_field()`, `esc_url_raw()`, `sanitize_hex_color()`, or explicit type casts.
- **Check nonces and capabilities**: verify nonces and `current_user_can(...)` on every form save, metabox save, settings page, and REST route `permission_callback`.
- **Prepared SQL**: always use `$wpdb->prepare()` for queries with dynamic values; never interpolate user input into SQL.
- **i18n**: always pass the literal string `'curtain-call'` (not a constant) to translation functions (`__()`, `_x()`, `esc_html_e()`) so WordPress.org Plugin Check passes.
- **Rewrite rules**: only call `flush_rewrite_rules()` on activation/deactivation, never on every `init` request.
- **No direct DB queries in views**: gather data in models or controllers, not inside templates.
- **WordPress.org Plugin Check readiness**: Curtain Call targets free distribution on the WordPress.org Plugin
  Directory. Prefix all globals, options, handles, CPTs, and hooks with `ccwp_` / `CCWP_`, pair `wp_unslash()` with
  sanitization on `$_POST`/`$_GET`, avoid external CDNs, and keep all PHP files guarded with `ABSPATH`.
