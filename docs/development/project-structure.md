# Project Structure

This guide maps every top-level directory in the repository so you know where source code lives, what gets compiled,
and what ships in the WordPress plugin ZIP.

## Top-level map

```text
curtain-call-wp/
├── plugin/             # The actual WordPress plugin (mounted to wp-content/plugins/CurtainCallWP)
├── resources/          # Frontend & admin source files (TypeScript, React, CSS, images)
├── dev/                # Local-only WordPress test theme and mu-plugins (not shipped)
├── docker/             # Dockerfile and custom entrypoint for the local WP container
├── scripts/            # Shell scripts for building ZIPs, running Mago, and Docker helpers
├── docs/               # Project and developer documentation
├── .agents/            # Canonical AI assistant rules, skills, and Antigravity subagents
├── .claude/            # Claude Code symlinks (rules, skills) and Claude-native subagents
├── .github/            # Composite GitHub Actions and release workflow
├── .wordpress/         # Local WordPress core mount (gitignored)
└── .mariadb/           # Local MariaDB data volume (gitignored)
```

## Inside `plugin/` (ships in the ZIP)

Only `plugin/` (minus dev-only files in `scripts/exclude-from.txt`) plus root `LICENSE` and `README.md` are packaged
into the distributable ZIP under the required `CurtainCallWP/` folder name.

```text
plugin/
├── CurtainCallWP.php       # Main plugin entry file (WP plugin header, constants, boot)
├── functions.php           # Global helper functions (ccwp_plugin_path, ccwp_plugin_url, etc.)
├── functions-dev.php       # Dev-only helpers (excluded from release ZIP)
├── composer.json           # PHP dependencies, PSR-4 autoloading, Mago scripts
├── mago.toml               # Mago formatter, linter, and static analyzer config (excluded from ZIP)
├── CurtainCall/            # PSR-4 PHP source (namespace CurtainCall\)
│   ├── CurtainCall.php     # Core bootstrapper — registers all WP hooks
│   ├── Controllers/        # Hook handlers: Init, Admin, Metaboxes, Settings, Frontend, REST
│   ├── Models/             # Production, CastAndCrew, CurtainCallPost, CurtainCallPivot + Traits/
│   ├── Data/               # DTOs for JS/REST serialization (ProductionData, CastCrewData, ImageData)
│   ├── LifeCycle/          # Activator, Deactivator, Uninstaller
│   ├── Support/            # View, Date, Str, Query utilities
│   └── Exceptions/         # Domain exceptions
├── views/                  # PHP templates rendered via CurtainCall\Support\View
│   ├── admin/              # Settings page, settings fields, and React metabox mount points
│   └── frontend/           # Single and archive templates for Productions and Cast & Crew
├── assets/                 # COMPILED JS, CSS, and FontAwesome fonts — NEVER edit directly
│   ├── admin/
│   ├── frontend/
│   └── fonts/
├── languages/              # Translation files (text domain: curtain-call-wp)
└── vendor/                 # Composer packages (production build strips dev deps)
```

## Inside `resources/` (source — edit here)

```text
resources/
├── js/
│   ├── admin/              # Bundle entry points (castcrew-metaboxes, production-metaboxes, sidebar)
│   ├── components/         # React components (metaboxes, Gutenberg Sidebar, BottomDrawer, DatePicker)
│   ├── stores/             # @wordpress/data store for Production <-> Cast & Crew relations
│   ├── hooks/              # Custom React hooks (useHasPostTitle, useIsEditorReady)
│   ├── data/               # JS data wrappers (ProductionData, CastCrewData)
│   ├── enums/              # MemberType, PostStatus, PostType
│   ├── icons/              # SVG React icon components
│   ├── types/              # TypeScript type definitions and global window declarations
│   └── utils/              # Constants, date helpers, post helpers
├── styles/
│   ├── shared/             # variables.css (--ccwp-* tokens), mixins.css, grid.css
│   ├── admin/              # Admin metabox, drawer, date picker, and settings styles (entry: plugin.css)
│   ├── frontend/           # Single & archive public styles (entry: plugin.css)
│   └── fontawesome/        # FontAwesome entry CSS
└── images/                 # Source icons/SVG assets
```

## Development-only directories (never shipped)

| Folder | Purpose |
|---|---|
| `dev/theme/` | Barebones WordPress theme (`curtain-call`) for testing frontend templates cleanly |
| `dev/mu-plugins/` | Must-use plugins for local dev (`mailpit-config.php` routes WP mail to Mailpit) |
| `docker/` | Custom WordPress + Apache + Composer + Xdebug container image |
| `scripts/` | Build, packaging, Mago, and Docker helper scripts |
| `.agents/` & `.claude/` | AI assistant rules, skills, and subagents (kept compatible across Antigravity and Claude Code) |
| `.github/` | Automated GitHub release workflow (triggers on `v*.*.*` tags) |

## Rule of thumb: what to edit

- **Edit:** `plugin/CurtainCall/`, `plugin/views/`, `resources/js/`, `resources/styles/`, `docs/`, `.agents/`.
- **Never hand-edit:** `plugin/assets/` (rebuilt by npm), `plugin/vendor/` (managed by Composer), `.claude/rules` or
  `.claude/skills` directly (they are symlinks to `.agents/`).
