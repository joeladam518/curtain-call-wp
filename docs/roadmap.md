# Modernization Roadmap

This roadmap tracks the planned upgrades to bring CurtainCallWP up to current WordPress, Node, TypeScript, and PHP
standards and prepare it for free release on the **WordPress.org Plugin Directory**.

## Locked-in standards & decisions

- **PHP floor:** Bump from PHP 8.1 to **PHP 8.3+** (WordPress's official recommendation, security-supported through Dec
  2027), tested through PHP 8.5/8.6.
- **PHP coding style:** **PSR-12 with 4 spaces** via Mago (never tabs), while following modern WordPress security,
  escaping, and API best practices.
- **Bundler:** Migrate from Rollup to WordPress's recommended **`@wordpress/scripts` (Webpack)** with a TypeScript
  config (`webpack.config.ts`) and auto-generated `.asset.php` dependency manifests.
- **JavaScript / TypeScript:** **Node 26 LTS**, TypeScript over JavaScript everywhere (including build/config scripts),
  ESLint config aligned with `joelhakerdotcom` (ESLint 10, `@stylistic/eslint-plugin` 6, `typescript-eslint`, React +
  React Hooks). Try TypeScript 7.x; use latest 6.x if `typescript-eslint` / bundler compatibility blocks 7.x.
- **Editor support:** Keep Gutenberg first-class **and** preserve Classic Editor backward compatibility.
- **Distribution goal:** Free release on the **WordPress.org Plugin Directory**.

---

## Phases

### Phase 1 — Agent config, docs & README *(completed)*

- Rewrote `AGENTS.md` and added `.agents/` rules, skills, and subagent (symlinked to `.claude/` for dual Antigravity +
  Claude Code support).
- Added `docs/` (`docs/development/`, `architecture.md`, `database.md`, `customization.md`, `roadmap.md`).
- Rewrote `README.md`.

### Phase 2 — Node 26, TypeScript 6/7 & ESLint modernization *(completed)*

- Pinned Node 26 LTS (`.nvmrc`, `package.json` `engines`, `.github/actions/node_install`, `.github/workflows/release.yml`,
  `@types/node` ^26).
- Upgraded to **TypeScript 6.0.3** (`typescript-eslint@8.74.0` currently caps TypeScript at `<6.1.0`, blocking TS 7.0)
  and modernized `tsconfig.node.json` / `tsconfig.web.json`.
- Ported `joelhakerdotcom`'s ESLint 10 + `@stylistic/eslint-plugin` 6 rules to `eslint.config.ts` (running natively on
  Node 26 via `--flag unstable_native_nodejs_ts_config`), paired with `@eslint-react/eslint-plugin` and
  `eslint-plugin-react-hooks`. Added `npm run lint:fix` and `npm run checkcode`.

### Phase 3 — Migrate Rollup → `@wordpress/scripts` (Webpack) *(completed)*

- Replaced Rollup and its Babel/PostCSS/Terser plugins with `@wordpress/scripts` + `webpack.config.ts`, executed
  natively on Node 26 via `scripts/webpack.ts` (zero `ts-node` dependencies, zero `.js` config files remaining).
- Enabled built-in `@wordpress/dependency-extraction-webpack-plugin`, `RtlCssPlugin`, and `webpack-remove-empty-scripts`
  to emit `.asset.php` manifests, `-rtl.css` stylesheets, and hashed FontAwesome `.woff2` fonts.
- Added `CurtainCall\Support\Asset` and updated `AdminController` and `FrontendController` to load script/style
  dependencies and content-hash versions from `.asset.php` (eliminating hardcoded 18-handle dependency arrays).

### Phase 4 — PHP 8.3+ & WordPress best practices *(completed)*

- Flattened `plugin/` into the repository root (standard WordPress.org plugin repo layout: `CurtainCallWP.php`,
  `composer.json`, `composer.lock`, `mago.toml`, `CurtainCall/`, `views/`, `assets/`, `vendor/` all at root) with
  explicit Docker mounts and `.nvmrc` wired across CI and build scripts.
- Bumped minimum PHP to **8.3+** across `CurtainCallWP.php`, `composer.json`, `mago.toml`,
  `docker/Dockerfile`, and `.github/workflows/release.yml`, and added `php-stubs/wordpress-stubs` +
  `stubs/wordpress-constants.php` for Mago static analysis.
- Built `CurtainCall\LifeCycle\Migrator` (checked on `plugins_loaded` via `ccwp_db_version` with a transient lock,
  clean `dbDelta()` DDL, and `hasColumn()` / `hasIndex()` idempotency helpers) and wired `Activator::run()` to it.
- Fixed WordPress best practices & bugs:
  - Removed per-request `flush_rewrite_rules()` calls from `InitController` (now flushed on activation/deactivation
    only, with CPTs/taxonomy registered in `Activator::run()` before flushing).
  - Fixed `CurtainCall::registerLocales()` to use `CCWP_TEXT_DOMAIN` on the `init` hook.
  - Fixed `RelationsRestController::getProductions()` arg schema (`cast_and_crew_id`) and parameterized `IN (...)`
    queries with `$wpdb->prepare()`.
  - Changed `CCWP_DEBUG` to respect `WP_DEBUG` instead of being hardcoded `true`.
  - Parameterized SQL in `Uninstaller` with `$wpdb->prepare()` (`%i` / `%s`) and allowed CLI autoloading in
    `functions.php` / `functions-dev.php` so `vendor/bin/mago` executes cleanly.
  - Added `wp_unslash()` + strict sanitization on `$_POST` / `$_GET` reads in metabox and admin controllers.
  - Fixed `Production::getPosts()` and `CastAndCrew::getPosts()` to query only their own CPT.
  - Fixed `single-ccwp_production.php` (`$gallery`, `home_url()`/`get_post_type_archive_link()`, escaping,
    `rel="noopener noreferrer"`), `single-ccwp_cast_and_crew.php`, `archive-ccwp_cast_and_crew.php`, and helper scripts
    (`setup_local.sh`, `clearcache.sh`, `update.sh`).

### Phase 5 — Theme-agnostic frontend & expanded Options page

- **Pre-change visual baseline (gitignored in `docs/local/`):** Before changing frontend CSS, inspect existing live
  theatre deployments with Chrome DevTools and write a local migration guide under `docs/local/` (gitignored) with the
  exact Settings page color values and Custom CSS snippet so live sites keep their exact current look after upgrading.
- Expand `Settings → Curtain Call WP` (`SettingsController`):
  - Full set of brand color controls (link highlight, button background/text, headings, borders/accents) with defaults
    synced to `variables.css`.
  - **Custom CSS** setting (safely sanitized, rendered via `wp_add_inline_style()` after plugin styles).
- Audit frontend templates and stylesheets against both modern **block themes** (e.g., Twenty Twenty-Five) and classic
  themes so layouts inherit typography/containers gracefully and stay easy to override.

### Phase 6 — WordPress.org Plugin Directory readiness

- Add a valid WordPress.org `readme.txt` (Contributors, Tags, Requires at least, Tested up to, Requires PHP,
  Stable tag, License, Changelog, Screenshots, FAQ).
- Run and pass the official **WordPress Plugin Check (PCP)** tool with zero errors and zero unresolved warnings.
- Verify license headers (MIT is GPL-compatible; document clearly for WP.org review), plugin header metadata, and
  `ABSPATH` guards on every PHP file.
- Verify `vendor/` production bundling and ensure all third-party libraries and fonts (FontAwesome) include
  required licenses and comply with WordPress.org guidelines (no external CDN calls, readable source linked for
  compiled JS/CSS).
- Prepare WordPress.org directory assets (plugin icon, banners, screenshots) and optional SVN deploy workflow once
  approved.
