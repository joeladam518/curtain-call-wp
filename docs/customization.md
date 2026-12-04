# Customization & Theming

CurtainCallWP is **theme-agnostic**: it adapts to both classic themes and modern WordPress block themes (light or dark)
out of the box, while giving theatre companies three layers of customization — from zero-code color pickers up to full
template overrides.

## Layer 1: Plugin Settings (`Curtain Call WP` admin menu)

Under the top-level **Curtain Call WP** menu in wp-admin (`wp-admin/admin.php?page=ccwp-settings`), site admins can
configure:

- **Links**
  - **Default Tickets URL** (`ccwp_default_ticket_url`): fallback link for the "Get Tickets" button when a production
    doesn't set its own ticket URL.
- **Headings & URLs**
  - **Productions Heading** (`ccwp_heading_productions`) & **Productions URL Slug** (`ccwp_slug_productions`):
    customize the archive `<h1>`, browser `<title>`, breadcrumb/credits label, and URL slug (defaults: `Productions`
    and `productions`, e.g. `Gigs` / `gigs`).
  - **Cast & Crew Heading** (`ccwp_heading_cast_and_crew`) & **Cast & Crew URL Slug** (`ccwp_slug_cast_and_crew`):
    customize the archive `<h1>`, browser `<title>`, breadcrumb label, and URL slug (defaults: `Cast and Crew` and
    `cast-and-crew`, e.g. `Talent` / `talent`). Permalinks flush automatically on save.
- **Colors** *(leave any theme-inherited field empty to adapt automatically to your active theme)*:
  - **Link Highlight Color** (`ccwp_color_link_highlight`) → `--ccwp-link-highlight` (default `#e74c3c`)
  - **Button Background Color** (`ccwp_color_button_background`) → `--ccwp-button-background-color` (default `#e74c3c`)
  - **Button Text Color** (`ccwp_color_button_text`) → `--ccwp-button-text-color` (default `#ffffff`)
  - **Heading & Name Color** (`ccwp_color_heading`) → `--ccwp-heading-color` (default `inherit`)
  - **Text Color** (`ccwp_color_text`) → `--ccwp-text-color` (default `inherit`)
  - **Muted Text Color** (`ccwp_color_text_muted`) → `--ccwp-text-muted` (default `color-mix(in srgb, currentColor 65%, transparent)`)
  - **Border & Divider Color** (`ccwp_color_border`) → `--ccwp-border-color` (default `color-mix(in srgb, currentColor 15%, transparent)`)
  - **Section Banner Background** (`ccwp_color_surface`) → `--ccwp-surface-color` (default `color-mix(in srgb, currentColor 8%, transparent)`)
  - **Section Banner Text** (`ccwp_color_surface_text`) → `--ccwp-surface-text-color` (default `inherit`)
- **Custom CSS**
  - **Additional Styles** (`ccwp_custom_css`): syntax-highlighted CSS editor (powered by WordPress's built-in CodeMirror
    editor). Safely sanitized and output via `wp_add_inline_style()` right after both the plugin stylesheet and the
    `:root` color variables so your overrides always win cleanly.

## Layer 2: CSS custom properties (`--ccwp-*`)

All spacing, breakpoints, layout containers, z-index layers, and semantic colors live as CSS custom properties in
`resources/styles/shared/variables.css`. All frontend resets (`box-sizing`, heading pseudo-elements, responsive images)
are scoped strictly inside `.ccwp-main` so they never bleed into your theme's header or footer.

You can override any token in **Curtain Call WP → Custom CSS**, **Appearance → Customize → Additional CSS**, or your
child theme stylesheet:

```css
:root {
    --ccwp-link-highlight: #8b1e3f;
    --ccwp-button-background-color: #8b1e3f;
    --ccwp-button-text-color: #ffffff;
    --ccwp-heading-color: #1a1a1a;
    --ccwp-text-color: #222222;
    --ccwp-main-container-max-width: 1200px;
}
```

### Key frontend CSS tokens

| Variable | Default | Used For |
|---|---|---|
| `--ccwp-link-highlight` | `rgb(231 76 60)` | Link hover highlights |
| `--ccwp-button-background-color` | `rgb(231 76 60)` | Primary CTA buttons ("Get Tickets") |
| `--ccwp-button-text-color` | `rgb(255 255 255)` | Button label text |
| `--ccwp-heading-color` | `inherit` | Section headings, production titles, cast & crew names |
| `--ccwp-text-color` | `inherit` | Body copy, dates, show times, venues, profile details |
| `--ccwp-text-muted` | `color-mix(in srgb, currentColor 65%, transparent)` | Secondary labels, self-titles, breadcrumb spacers, inactive A–Z links |
| `--ccwp-border-color` | `color-mix(in srgb, currentColor 15%, transparent)` | Section borders and horizontal dividers |
| `--ccwp-surface-color` | `color-mix(in srgb, currentColor 8%, transparent)` | Section banner backgrounds (e.g., Production History) |
| `--ccwp-surface-text-color` | `inherit` | Section banner heading text |
| `--ccwp-main-container-max-width` | `var(--wp--style--global--wide-size, 1240px)` | Inner container max width (aligns automatically with block theme wide size) |
| `--ccwp-main-padding-top` / `--ccwp-main-padding-bottom` | `20px` / `40px` | Outer vertical padding on `.ccwp-main` |
| `--ccwp-main-container-padding-x` | `20px` | Horizontal inner container padding |

> **Backward-compatible aliases:** `--ccwp-production-name-color` and `--ccwp-castcrew-name-color` default to
> `var(--ccwp-heading-color)`, and `--ccwp-text` defaults to `var(--ccwp-text-color)` so existing theme overrides keep
> working.

## Layer 3: Theme template overrides

`FrontendController` only loads the plugin's bundled PHP templates when the active theme (classic or block) does **not**
provide its own CPT-specific template. When a block theme is active, the bundled templates render the theme's own
`header` and `footer` block template parts automatically via `CurtainCall\Support\View::renderHeader()` /
`renderFooter()`.

To completely customize a layout:

- **Classic themes:** copy any template below from `views/frontend/` into the root of your theme (or child theme).
- **Block themes:** create the matching HTML template in your theme's `templates/` directory (or via **Appearance →
  Editor → Templates**).

| Plugin Fallback Template | Classic Theme Override | Block Theme Slug | Renders |
|---|---|---|---|
| `single-ccwp_production.php` | `single-ccwp_production.php` | `single-ccwp_production` | Single production page (poster, dates, tickets, cast & crew) |
| `archive-ccwp_production.php` | `archive-ccwp_production.php` | `archive-ccwp_production` | Productions archive (Now Showing, Upcoming, Past) |
| `single-ccwp_cast_and_crew.php` | `single-ccwp_cast_and_crew.php` | `single-ccwp_cast_and_crew` | Single cast/crew bio page + linked production credits |
| `archive-ccwp_cast_and_crew.php` | `archive-ccwp_cast_and_crew.php` | `archive-ccwp_cast_and_crew` | Alphabetical cast & crew directory (A–Z jump nav) |

Inside custom PHP theme templates, you can use the plugin's models directly (`CurtainCall\Models\Production`,
`CurtainCall\Models\CastAndCrew`) to query linked cast/crew, formatted show dates, ticket URLs, and chronological state.
