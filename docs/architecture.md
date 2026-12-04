# Architecture

CurtainCallWP uses a controller-and-model PHP architecture paired with React (`@wordpress/*`) admin UIs that work in
both **Gutenberg** and the **Classic Editor**.

## Bootstrap flow

```text
CurtainCallWP.php
  ├── Defines constants (CCWP_PLUGIN_NAME, CCWP_PLUGIN_VERSION, CCWP_PLUGIN_PATH, CCWP_TEXT_DOMAIN, CCWP_DEBUG)
  ├── Loads vendor/autoload.php (PSR-4 CurtainCall\ + functions.php)
  ├── CurtainCall::registerLifeCycleHooks(__FILE__)  → Activator, Deactivator, Uninstaller
  └── CurtainCall::run() → boot()
        ├── plugins_loaded      → Migrator::maybeUpgrade()
        ├── init                → registerLocales()
        ├── loadInitHooks()     → InitController, RelationsRestController
        ├── loadAdminHooks()    → SettingsController, Admin*MetaboxController, AdminController
        └── loadFrontendHooks() → FrontendController
```

All WordPress actions and filters are wired centrally inside `CurtainCall/CurtainCall.php`.

## Controllers (`CurtainCall/Controllers/`)

| Controller | Responsibility |
|---|---|
| `InitController` | Registers CPTs (`ccwp_production`, `ccwp_cast_and_crew`), `ccwp_production_seasons` taxonomy, and REST-exposed post meta |
| `AdminController` | Enqueues admin CSS, Classic/Gutenberg JS bundles, localizes `CCWP_DATA`/`CCWP_SETTINGS`, auto-generates post titles on save |
| `AdminProductionMetaboxController` | Registers & saves Production Details metabox and (Classic Editor only) Cast & Crew assignment metabox |
| `AdminCastCrewMetaboxController` | Registers & saves Cast & Crew Details metabox and (Classic Editor only) Productions assignment metabox |
| `SettingsController` | Registers top-level `Curtain Call WP` admin menu (`admin.php?page=ccwp-settings`), Plugins action link, Settings API sections/fields (links, brand colors, CodeMirror Custom CSS), and picker/editor assets |
| `FrontendController` | Enqueues frontend CSS + FontAwesome + inline brand color CSS vars + sanitized Custom CSS; loads fallback single/archive templates when classic or block themes don't override them |
| `RelationsRestController` | Exposes `ccwp/v1` REST endpoints for reading, attaching (upsert), and detaching Production ↔ Cast & Crew links |

## Models, traits & DTOs

### Models (`CurtainCall/Models/`)

- **`CurtainCallPost`** (abstract base): wraps `WP_Post` via `HasWordPressPost`, loads/saves meta via `HasMeta`, and
  provides dynamic attributes via `HasAttributes`. Instantiate via `Model::find($id)`, `Model::make($wpPost)`, or
  `Model::fromArray($row)`.
- **`Production`**: adds `HasCastAndCrew`, date-based queries (`getCurrentPosts()`, `getFuturePosts()`,
  `getPastPosts()`), chronological state (`isCurrent()`, `isFuture()`, `isPast()`), smart date formatting
  (`getFormattedShowDates()`), and ticket URL fallback (`getTicketUrl()`).
- **`CastAndCrew`**: adds `HasProductions`, alphabetical directory index (`getAlphaIndexes()`), `getFullName()`,
  `getBirthPlace()`, `hasSocialMedia()`, and `rolesByProductionId()`.
- **`CurtainCallPivot`**: models a row in `{prefix}ccwp_castandcrew_production`.

### DTOs (`CurtainCall/Data/`)

`ProductionData`, `CastCrewData`, and `ImageData` serialize models into predictable shapes for both REST API responses
and localized `window.CCWP_DATA` payloads.

### Templates (`views/` & `CurtainCall\Support\View`)

- `View::make('admin/settings-page.php', $data)->render()` compiles a PHP template with `$data` extracted into local
  scope.
- `View::path('frontend/single-ccwp_production.php')` returns the absolute path for WordPress's `single_template` and
  `archive_template` filters.

## Dual-editor architecture (Gutenberg + Classic Editor)

| Surface | Gutenberg (Block Editor) | Classic Editor |
|---|---|---|
| Details fields | React metabox (`ProductionDetailsMetabox` / `CastCrewDetailsMetabox`) + REST meta | Same React details metabox saved via `save_post_ccwp_*` POST handler |
| Production ↔ Cast & Crew links | Gutenberg `Sidebar` + `BottomDrawer` (`resources/js/admin/sidebar.tsx`) using `@wordpress/data` store + `ccwp/v1` REST API | React metabox (`ProductionCastCrewMetabox` / `CastCrewProductionsMetabox`) shown when `!$screen->is_block_editor()`, saved via `save_post_ccwp_*` |
| Enqueue hook | `enqueue_block_editor_assets` | `admin_enqueue_scripts` |

## REST API (`ccwp/v1`)

All endpoints require the `edit_posts` capability (`RelationsRestController`).

| Method & Route | Parameters | Behavior |
|---|---|---|
| `GET /wp-json/ccwp/v1/relations/cast-crew` | `production_id`, optional `type` (`cast`\|`crew`) | Lists cast/crew linked to a production, sorted by `custom_order` then last name |
| `GET /wp-json/ccwp/v1/relations/productions` | `cast_and_crew_id` | Lists productions linked to a cast/crew member, newest first |
| `POST /wp-json/ccwp/v1/relations` | `production_id`, `cast_and_crew_id`, `type`, optional `role`, `custom_order` | Upserts a pivot row |
| `DELETE /wp-json/ccwp/v1/relations` | `production_id`, `cast_and_crew_id`, optional `type` | Removes matching pivot row(s) |
