---
name: add-plugin-setting
description: >-
  Add a new option to the CurtainCallWP admin settings page (Settings -> Curtain Call WP) and wire it safely through
  WordPress Settings API, frontend output, deactivation, and uninstall cleanup. Use when adding brand colors, custom
  CSS, default URLs, or other plugin options. Not for post meta fields on Productions or Cast & Crew posts.
---

# Add a plugin setting

Settings live under **Settings → Curtain Call WP** (`options-general.php?page=ccwp-settings`, option group
`ccwp-settings`, page slug `ccwp`). Every option has several sync partners that must be updated together.

## Steps

1. **Register the option and field** in `plugin/CurtainCall/Controllers/SettingsController.php`:
   - Prefix the option name with `ccwp_` (e.g., `ccwp_color_heading`, `ccwp_custom_css`).
   - Add a `add_settings_section()` call if introducing a new settings group.
   - Call `register_setting('ccwp-settings', 'ccwp_<name>', [...])` with an explicit `type`, `description`,
     `sanitize_callback`, `show_in_rest`, and `default`.
   - Call `add_settings_field(...)` pointing to an existing field renderer (`renderTextField`, `renderColorField`) or a
     new renderer method backed by a view in `plugin/views/admin/`.
   - Use `CCWP_TEXT_DOMAIN` for all labels, descriptions, and help text.

2. **Add a field template (if needed)** in `plugin/views/admin/`:
   - Start with `declare(strict_types=1);` and the `ABSPATH` / `CCWP_PLUGIN_PATH` guard.
   - Escape all attributes and output (`esc_attr()`, `esc_html()`, `esc_textarea()`).
   - Add any admin-only field styles in `resources/styles/admin/settings-page.css` (already imported by
     `resources/styles/admin/plugin.css`).

3. **Consume the option on the frontend**:
   - For **brand colors / CSS tokens**: add the token default to `resources/styles/shared/variables.css`, read the option
     in `FrontendController::generateCustomColorCss()`, validate/sanitize it, and inject it into `:root` via
     `wp_add_inline_style(CCWP_PLUGIN_NAME, ...)`.
   - For **custom CSS**: sanitize safely before outputting via `wp_add_inline_style()` after the plugin's base
     stylesheet so overrides win cleanly.
   - For **behavioral options**: read with `get_option('ccwp_<name>', $default)` in the relevant controller or model.

4. **Update lifecycle cleanup (required sync partners)**:
   - `plugin/CurtainCall/LifeCycle/Deactivator.php` — add `unregister_setting('ccwp-settings', 'ccwp_<name>');`
   - `plugin/CurtainCall/LifeCycle/Uninstaller.php` — add `delete_option('ccwp_<name>');`

5. **Document the option**:
   - Update `docs/database.md` (Options table) and `docs/customization.md` (if user-facing styling/branding).

## Verify

1. Run PHP checks:
   ```bash
   cd plugin && composer lint && composer analyze
   ```
2. If you touched CSS/JS, rebuild and check:
   ```bash
   npm run dev && npm run lint && npm run typecheck
   ```
3. In wp-admin (`http://wpsite.test/wp-admin/options-general.php?page=ccwp-settings`), save a value, reload to confirm
   persistence, clear the value to confirm fallback to the default, and inspect the frontend page source to verify the
   rendered output/inline CSS.
