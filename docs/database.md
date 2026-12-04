# Database Design

CurtainCallWP stores content using WordPress's native post/meta/taxonomy tables and adds **one custom pivot table** to
model the many-to-many relationship between Productions and Cast & Crew (with role, type, and billing order).

## Entity relationship

```text
wp_posts (ccwp_production) ──< wp_ccwp_castandcrew_production >── wp_posts (ccwp_cast_and_crew)
       │
       └── wp_term_relationships ── wp_terms (ccwp_production_seasons)
```

One person can appear in many productions — and can even hold multiple entries on the same production (for example, as
both **cast** and **crew**).

## Custom post types

| Model | Post Type | Archive Slug | Supports | REST API |
|---|---|---|---|---|
| `Production` | `ccwp_production` | `/productions` | `title`, `editor`, `thumbnail`, `custom-fields` | Enabled (`show_in_rest`) |
| `CastAndCrew` | `ccwp_cast_and_crew` | `/cast-and-crew` | `title`, `editor`, `thumbnail`, `custom-fields` | Enabled (`show_in_rest`) |

Post titles and slugs are auto-generated on save by `AdminController::setTitleOnPostSave()`:
- **Production:** `<name> - <start year>` (e.g., `Hamlet - 2026`)
- **Cast & Crew:** `<name_first> <name_last>`

## Taxonomy

| Taxonomy | Attached To | Slug | Hierarchical |
|---|---|---|---|
| `ccwp_production_seasons` | `ccwp_production` | `/seasons` | Yes (category-style) |

## Custom pivot table

**Table name:** `{wpdb->prefix}ccwp_castandcrew_production` (typically `wp_ccwp_castandcrew_production`)

**Model:** `CurtainCall/Models/CurtainCallPivot.php`  
**Created & migrated in:** `CurtainCall/LifeCycle/Migrator.php` via `dbDelta()` (`DB_VERSION = '1.0.0'`)

| Column | SQL Type | Default | Purpose |
|---|---|---|---|
| `production_id` | `BIGINT UNSIGNED NOT NULL` | — | Post ID of the `ccwp_production` post |
| `cast_and_crew_id` | `BIGINT UNSIGNED NOT NULL` | — | Post ID of the `ccwp_cast_and_crew` post |
| `type` | `VARCHAR(191) NULL` | `'cast'` | `'cast'` or `'crew'` |
| `role` | `VARCHAR(191) NULL` | `NULL` | Character name (cast) or job title (crew, e.g. `"Director"`) |
| `custom_order` | `SMALLINT UNSIGNED NULL` | `NULL` | Display/billing sort order (lower numbers appear first) |

### Querying & writing pivot rows

- **PHP models:** Use `Production::getCastAndCrew()`, `Production::saveCastAndCrew()`, `CastAndCrew::getProductions()`,
  and `CastAndCrew::saveProductions()` (via `HasCastAndCrew` and `HasProductions`). When joined, pivot columns are
  aliased with `ccwp_join_` and hydrated onto `$model->ccwp_join` (`CurtainCallPivot`).
- **REST API (Gutenberg):** `RelationsRestController` (`POST /ccwp/v1/relations`, `DELETE /ccwp/v1/relations`) upserts
  and deletes rows directly by `(production_id, cast_and_crew_id, type)`.

## Post meta keys

All post meta uses leading-underscore keys (hidden from WordPress's raw Custom Fields box) and is registered with
`show_in_rest => true` in `InitController.php` so both Gutenberg and Classic Editor share the same storage.

### Production meta (`_ccwp_production_*`)

| Meta Key | Model Property | Format / Sanitization |
|---|---|---|
| `_ccwp_production_name` | `$production->name` | `sanitize_text_field` |
| `_ccwp_production_date_start` | `$production->date_start` | `YYYY-MM-DD` (`Date::reformat`) |
| `_ccwp_production_date_end` | `$production->date_end` | `YYYY-MM-DD` (`Date::reformat`) |
| `_ccwp_production_show_times` | `$production->show_times` | `sanitize_text_field` |
| `_ccwp_production_ticket_url` | `$production->ticket_url` | `esc_url_raw` (`http`/`https`) |
| `_ccwp_production_venue` | `$production->venue` | `sanitize_text_field` |

### Cast & Crew meta (`_ccwp_cast_crew_*`)

| Meta Key | Model Property | Format / Sanitization |
|---|---|---|
| `_ccwp_cast_crew_name_first` | `$member->name_first` | `sanitize_text_field` |
| `_ccwp_cast_crew_name_last` | `$member->name_last` | `sanitize_text_field` |
| `_ccwp_cast_crew_self_title` | `$member->self_title` | `sanitize_text_field` (e.g., `"Actor"`, `"Director"`) |
| `_ccwp_cast_crew_birthday` | `$member->birthday` | `YYYY-MM-DD` (`Date::reformat`) |
| `_ccwp_cast_crew_hometown` | `$member->hometown` | `sanitize_text_field` |
| `_ccwp_cast_crew_website_link` | `$member->website_link` | `esc_url_raw` |
| `_ccwp_cast_crew_facebook_link` | `$member->facebook_link` | `esc_url_raw` |
| `_ccwp_cast_crew_twitter_link` | `$member->twitter_link` | `esc_url_raw` |
| `_ccwp_cast_crew_instagram_link` | `$member->instagram_link` | `esc_url_raw` |
| `_ccwp_cast_crew_fun_fact` | `$member->fun_fact` | `sanitize_text_field` |

## WordPress options (`wp_options`)

| Option Key | Purpose | Registered / Cleaned Up |
|---|---|---|
| `ccwp_db_version` | Schema version stored on activation | `Activator` / `Uninstaller` |
| `ccwp_default_ticket_url` | Fallback "Get Tickets" URL when a production has none | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_heading_productions` | Custom page heading, `<title>`, and breadcrumb label for Productions (default `Productions`) | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_slug_productions` | Custom URL rewrite slug for Productions (default `productions`) | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_heading_cast_and_crew` | Custom page heading, `<title>`, and breadcrumb label for Cast & Crew (default `Cast and Crew`) | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_slug_cast_and_crew` | Custom URL rewrite slug for Cast & Crew (default `cast-and-crew`) | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_flush_rewrite_rules` | One-shot internal flag to flush permalinks on next `init` after slug changes | `SettingsController` / `Uninstaller` |
| `ccwp_color_link_highlight` | Hex override for `--ccwp-link-highlight` | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_color_button_background` | Hex override for `--ccwp-button-background-color` | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_color_button_text` | Hex override for `--ccwp-button-text-color` | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_color_heading` | Hex override for `--ccwp-heading-color` | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_color_text` | Hex override for `--ccwp-text-color` | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_color_text_muted` | Hex override for `--ccwp-text-muted` | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_color_border` | Hex override for `--ccwp-border-color` | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_color_surface` | Hex override for `--ccwp-surface-color` | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_color_surface_text` | Hex override for `--ccwp-surface-text-color` | `SettingsController` / `Deactivator` / `Uninstaller` |
| `ccwp_custom_css` | Sanitized custom CSS output after frontend styles | `SettingsController` / `Deactivator` / `Uninstaller` |

## Plugin lifecycle & migrations

- **Activation (`Activator`):** creates `{prefix}ccwp_castandcrew_production`, sets `ccwp_db_version`, flushes rewrite
  rules.
- **Deactivation (`Deactivator`):** unregisters CPTs, taxonomy, and settings, and flushes rewrite rules. **Data is
  preserved.**
- **Uninstall (`Uninstaller`):** drops `{prefix}ccwp_castandcrew_production`, deletes all `ccwp_production` and
  `ccwp_cast_and_crew` posts, deletes `_ccwp_production_%` and `_ccwp_cast_crew_%` post meta, deletes
  `ccwp_production_seasons` terms, deletes all `ccwp_*` options, and flushes rewrite rules.
- **Schema migrations (`Migrator`):** WordPress does not re-run `register_activation_hook()` on plugin updates, so
  `CurtainCall\LifeCycle\Migrator::maybeUpgrade()` checks `ccwp_db_version` on `plugins_loaded` (with a 60-second
  `ccwp_db_migrating` transient lock) and runs `Migrator::run()` whenever `Migrator::DB_VERSION` advances. See
  `.agents/skills/db-migration/SKILL.md` for the full `dbDelta()` and idempotent migration checklist.
