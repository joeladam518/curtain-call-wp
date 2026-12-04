---
trigger: glob
description: "Gutenberg (block editor) and Classic Editor dual-compatibility rules for post meta, metaboxes, sidebar panels, and relationships."
globs: "**/plugin/CurtainCall/Controllers/Admin*.php, **/plugin/CurtainCall/Controllers/InitController.php, **/plugin/CurtainCall/Controllers/RelationsRestController.php, **/resources/js/admin/**/*.tsx, **/resources/js/components/**/*.tsx, **/resources/js/stores/**/*.ts"
paths:
  - "plugin/CurtainCall/Controllers/Admin*.php"
  - "plugin/CurtainCall/Controllers/InitController.php"
  - "plugin/CurtainCall/Controllers/RelationsRestController.php"
  - "resources/js/admin/**/*.tsx"
  - "resources/js/components/**/*.tsx"
  - "resources/js/stores/**/*.ts"
---

# Gutenberg & Classic Editor compatibility

CurtainCallWP must stay modern for the WordPress block editor (Gutenberg) **and** remain backward compatible with the Classic Editor (and older editor setups) as much as possible.

## How the two editors work here

- **Block Editor (Gutenberg)**:
  - Loads `resources/js/admin/sidebar.tsx` via `enqueue_block_editor_assets` (`AdminController::enqueueEditorAssets()`).
  - Manages Production ↔ Cast & Crew links through the `Sidebar` and `BottomDrawer` components backed by the `@wordpress/data` store (`resources/js/stores/relations-store.ts`) and the REST API (`ccwp/v1/relations`).
  - Details metaboxes (`ProductionDetailsMetabox`, `CastCrewDetailsMetabox`) render in the editor area and also sync with registered REST post meta (`InitController::register*Meta()`).
- **Classic Editor**:
  - Loads `resources/js/admin/production-metaboxes.tsx` or `resources/js/admin/castcrew-metaboxes.tsx` via `admin_enqueue_scripts`.
  - Renders both the details metabox and the relationship metabox (`ProductionCastCrewMetabox` / `CastCrewProductionsMetabox`) when `!$screen->is_block_editor()`.
  - Saves via standard `save_post_ccwp_*` POST handlers with nonces (`AdminProductionMetaboxController`, `AdminCastCrewMetaboxController`).

## Rules when changing fields or relationships

1. **Keep both editors in sync**: adding, renaming, or changing a Production or Cast & Crew field must update:
   - The model's `$ccwp_meta` list (`Production.php` or `CastAndCrew.php`)
   - REST meta registration in `InitController.php` (`show_in_rest => true`)
   - Classic POST save handler in `AdminProductionMetaboxController.php` or `AdminCastCrewMetaboxController.php`
   - Initial localized data in `AdminController.php`
   - React UI components & TypeScript types in `resources/js/`
2. **Guard block-editor APIs**: never assume `wp.editor`, `wp.editPost`, or `wp.plugins` exist on Classic Editor screens; keep Gutenberg-only bundles enqueued exclusively on `enqueue_block_editor_assets`.
3. **Preserve pivot integrity**: both the REST endpoints (`RelationsRestController`) and Classic metabox save handlers (`HasCastAndCrew`, `HasProductions`) write to `{prefix}ccwp_castandcrew_production`. Changes to pivot columns (`production_id`, `cast_and_crew_id`, `type`, `role`, `custom_order`) must update both paths.
4. **Never break post title auto-generation**: `AdminController::setTitleOnPostSave()` builds post titles and slugs from meta fields on save — verify changes work in both editors.
