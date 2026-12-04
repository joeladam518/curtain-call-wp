# Project Structure

CurtainCallWP uses the standard WordPress.org plugin root layout: the plugin entry file (`CurtainCallWP.php`),
`composer.json`, `package.json`, PHP source (`CurtainCall/`), templates (`views/`), and compiled assets (`assets/`) all
live at the repository root. `scripts/build.sh` packages only runtime files using `scripts/exclude-from.txt`.

## Top-level map

```text
curtain-call-wp/
├── CurtainCallWP.php   # Main plugin entry file (WP plugin header, constants, boot)
├── functions.php       # Global helper functions (ccwp_plugin_path, ccwp_plugin_url, etc.)
├── functions-dev.php   # Dev-only helpers (excluded from release ZIP)
├── index.php           # Directory-listing guard
├── composer.json       # PHP dependencies, PSR-4 autoloading, Mago scripts
├── mago.toml           # Mago formatter, linter, and static analyzer config (excluded from ZIP)
├── package.json        # Node 26 frontend build, ESLint, and TypeScript scripts
├── webpack.config.ts   # @wordpress/scripts Webpack configuration
├── eslint.config.ts    # ESLint 10 + @stylistic + React rules
├── CurtainCall/        # PSR-4 PHP source (namespace CurtainCall\) — ships in ZIP
├── views/              # PHP templates (admin/ and frontend/) — ships in ZIP
├── assets/             # COMPILED JS, CSS, .asset.php, and fonts — NEVER edit directly
├── languages/          # Translation files (text domain: curtain-call-wp) — ships in ZIP
├── vendor/             # Composer packages (prod build strips dev deps) — ships in ZIP
├── resources/          # Frontend & admin source files (TypeScript, React, CSS, images)
├── stubs/              # WordPress constant stubs for Mago static analysis (not shipped)
├── dev/                # Local-only WordPress test theme and mu-plugins (not shipped)
├── docker/             # Dockerfile and custom entrypoint for the local WP container
├── scripts/            # Shell & TS scripts for Webpack, ZIP builds, Mago, and Docker helpers
├── docs/               # Project and developer documentation (docs/local/ is gitignored)
├── .agents/            # Canonical AI assistant rules, skills, and Antigravity subagents
├── .claude/            # Claude Code symlinks (rules, skills) and Claude-native subagents
├── .github/            # Composite GitHub Actions and release workflow
├── .wordpress/         # Local WordPress core mount (gitignored)
└── .mariadb/           # Local MariaDB data volume (gitignored)
```

## PHP source (`CurtainCall/` & `views/`)

```text
CurtainCall/
├── CurtainCall.php     # Core bootstrapper — registers all WP hooks
├── Controllers/        # Hook handlers: Init, Admin, Metaboxes, Settings, Frontend, REST
├── Models/             # Production, CastAndCrew, CurtainCallPost, CurtainCallPivot + Traits/
├── Data/               # DTOs for JS/REST serialization (ProductionData, CastCrewData, ImageData)
├── LifeCycle/          # Activator, Deactivator, Migrator, Uninstaller
├── Support/            # Asset, View, Date, Str, Query utilities
└── Exceptions/         # Domain exceptions

views/
├── admin/              # Settings page, settings fields, and React metabox mount points
└── frontend/           # Single and archive templates for Productions and Cast & Crew
```

## Frontend source (`resources/` — edit here)

```text
resources/
├── js/
│   ├── admin/          # Bundle entry points (castcrew-metaboxes, production-metaboxes, sidebar)
│   ├── components/     # React components (metaboxes, Gutenberg Sidebar, BottomDrawer, DatePicker)
│   ├── stores/         # @wordpress/data store for Production <-> Cast & Crew relations
│   ├── hooks/          # Custom React hooks (useHasPostTitle, useIsEditorReady)
│   ├── data/           # JS data wrappers (ProductionData, CastCrewData)
│   ├── enums/          # MemberType, PostStatus, PostType
│   ├── icons/          # SVG React icon components
│   ├── types/          # TypeScript type definitions and global window declarations
│   └── utils/          # Constants, date helpers, post helpers
├── styles/
│   ├── shared/         # variables.css (--ccwp-* tokens), mixins.css, grid.css
│   ├── admin/          # Admin metabox, drawer, date picker, and settings styles (entry: plugin.css)
│   └── frontend/       # Single & archive public styles (entry: plugin.css)
└── images/             # Source icons/SVG assets
```

## Development-only directories (never shipped)

| Folder | Purpose |
|---|---|
| `resources/` | TypeScript/React/PostCSS source compiled into `assets/` |
| `stubs/` | WordPress runtime constant stubs for Mago static analysis |
| `dev/theme/` | Barebones WordPress theme (`curtain-call`) for testing frontend templates cleanly |
| `dev/mu-plugins/` | Must-use plugins for local dev (`mailpit-config.php` routes WP mail to Mailpit) |
| `docker/` | Custom WordPress + Apache + Composer + Xdebug container image |
| `scripts/` | Build, Webpack runner, packaging, Mago, and Docker helper scripts |
| `.agents/` & `.claude/` | AI assistant rules, skills, and subagents (kept compatible across Antigravity and Claude Code) |
| `.github/` | Automated GitHub release workflow (triggers on `v*.*.*` tags) |

## Rule of thumb: what to edit

- **Edit:** `CurtainCall/`, `views/`, `resources/js/`, `resources/styles/`, `docs/`, `.agents/`.
- **Never hand-edit:** `assets/` (rebuilt by npm), `vendor/` (managed by Composer), `.claude/rules` or `.claude/skills`
  directly (they are symlinks to `.agents/`).
