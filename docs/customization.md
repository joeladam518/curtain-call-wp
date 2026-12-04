# Customization & Theming

CurtainCallWP is designed to be **theme-agnostic**: it works out of the box with any WordPress theme while giving
theatre companies three clean layers of customization — from zero-code color pickers up to full template overrides.

## Layer 1: Plugin Settings (`Settings → Curtain Call WP`)

Under **Settings → Curtain Call WP** in wp-admin, site admins can configure:

- **Default Tickets URL** (`ccwp_default_ticket_url`): fallback link for the "Get Tickets" button when an individual
  production doesn't set its own ticket URL.
- **Brand Colors**:
  - **Link Highlight Color** (`ccwp_color_link_highlight`) → `--ccwp-link-highlight` (default `#e74c3c`)
  - **Button Background Color** (`ccwp_color_button_background`) → `--ccwp-button-background-color` (default `#e74c3c`)
  - **Button Text Color** (`ccwp_color_button_text`) → `--ccwp-button-text-color` (default `#ffffff`)

When set, `FrontendController::enqueueStyles()` outputs an inline `:root { ... }` block right after the plugin's
frontend stylesheet via `wp_add_inline_style()`.

> **Planned expansion (Phase 5):** Additional brand color tokens and a dedicated **Custom CSS** editor directly on the
> Settings page. See [Roadmap](roadmap.md).

## Layer 2: CSS custom properties (`--ccwp-*`)

All spacing, breakpoints, z-index layers, and colors live as CSS custom properties in
`resources/styles/shared/variables.css`. Theatre companies can override any of them in **Appearance → Customize →
Additional CSS** (or their child theme stylesheet) without fighting high-specificity selectors:

```css
:root {
    --ccwp-link-highlight: #8b1e3f;
    --ccwp-button-background-color: #8b1e3f;
    --ccwp-button-text-color: #ffffff;
    --ccwp-production-name-color: #1a1a1a;
    --ccwp-castcrew-name-color: #1a1a1a;
    --ccwp-text: #222222;
}
```

### Key frontend CSS tokens

| Variable | Default | Used For |
|---|---|---|
| `--ccwp-link-highlight` | `rgb(231 76 60)` | Link hover highlights |
| `--ccwp-button-background-color` | `rgb(231 76 60)` | Primary CTA buttons ("Get Tickets") |
| `--ccwp-button-text-color` | `rgb(255 255 255)` | Button label text |
| `--ccwp-production-name-color` | `#333333` | Production headings/titles |
| `--ccwp-castcrew-name-color` | `#333333` | Cast & crew headings/titles |
| `--ccwp-text` | `rgb(17 17 17)` | Body copy inside `.ccwp-main` |
| `--ccwp-light-grey` / `--ccwp-medium-grey` / `--ccwp-dark-grey` | Greys | Borders, dividers, secondary metadata |

## Layer 3: Theme template overrides

`FrontendController` only loads the plugin's bundled PHP templates when the active theme (or child theme) does **not**
provide its own template for that post type.

To completely customize a layout, copy any of these templates from `plugin/views/frontend/` into the root of your theme
(or child theme):

| Plugin Fallback Template | Theme Override Filename | Renders |
|---|---|---|
| `single-ccwp_production.php` | `single-ccwp_production.php` | Single production page (poster, dates, tickets, cast & crew) |
| `archive-ccwp_production.php` | `archive-ccwp_production.php` | Productions archive (Now Showing, Upcoming, Past) |
| `single-ccwp_cast_and_crew.php` | `single-ccwp_cast_and_crew.php` | Single cast/crew bio page + linked production credits |
| `archive-ccwp_cast_and_crew.php` | `archive-ccwp_cast_and_crew.php` | Alphabetical cast & crew directory (A–Z jump nav) |

Inside custom theme templates, you can use the plugin's models directly (`CurtainCall\Models\Production`,
`CurtainCall\Models\CastAndCrew`) to query linked cast/crew, formatted show dates, ticket URLs, and chronological state.
