---
trigger: glob
description: "Theme-agnostic frontend CSS, --ccwp-* CSS custom properties, PostCSS imports, and admin vs frontend stylesheet separation."
globs: "**/resources/styles/**/*.css, **/plugin/views/**/*.php"
paths:
  - "resources/styles/**/*.css"
  - "plugin/views/**/*.php"
---

# Styling & theming rules

## Theme-agnostic frontend design

- Frontend styles must work across any WordPress theme (classic or block themes) without breaking theme typography, headers, footers, or global resets.
- Prefix all plugin CSS classes with `ccwp-` (or scope nested selectors inside `.ccwp-main` / `.ccwp-*` roots) so styles never leak into the host theme.
- Avoid `!important` and overly specific selectors so theatre companies can easily override plugin styles via the Settings page Custom CSS or a child theme.

## CSS custom properties (`--ccwp-*`)

- Define design tokens (colors, spacing, breakpoints, z-index) in `resources/styles/shared/variables.css`.
- Always use `var(--ccwp-*)` for brand colors (links, buttons, headings, surfaces) instead of hardcoding hex/rgb values in component stylesheets.
- Brand color overrides from the Settings page are injected inline on `:root` via `wp_add_inline_style()` in `FrontendController::enqueueStyles()`. Keep option names, CSS variable names, and defaults in sync between `SettingsController`, `FrontendController`, and `variables.css`.

## Stylesheet organization & build

- **Shared**: `resources/styles/shared/` (`variables.css`, `mixins.css`, `grid.css`).
- **Frontend**: `resources/styles/frontend/` — entry is `resources/styles/frontend/plugin.css`.
- **Admin**: `resources/styles/admin/` — entry is `resources/styles/admin/plugin.css`.
- **Imports**: when you add a new CSS file, import it in the matching `plugin.css` entry file. Missing imports fail silently and produce unstyled markup.
- Never edit compiled CSS under `plugin/assets/`. Rebuild with `npm run dev` or `npm run build`.
- Indentation is **4 spaces** (never tabs).
