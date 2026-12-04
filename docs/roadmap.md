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
  masked Docker mounts and `.nvmrc` wired across CI and build scripts.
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

### Phase 5 — Theme-agnostic frontend & expanded Options page *(completed)*

- **Pre-change visual baseline (gitignored in `docs/local/`):** Inspected live theatre deployment and captured exact
  Settings values and Custom CSS in `docs/local/` (gitignored) for lossless upgrading.
- **Top-level Settings page & expanded options (`SettingsController`):**
  - Moved the settings screen from **Settings → Curtain Call WP** to its own top-level **Curtain Call WP** admin menu
    (`admin.php?page=ccwp-settings`, `dashicons-tickets-alt`) with a quick **Settings** link on the Plugins list.
  - Added customizable CPT page headings and URL slugs (`ccwp_heading_productions`, `ccwp_slug_productions`,
    `ccwp_heading_cast_and_crew`, `ccwp_slug_cast_and_crew`) with collision validation and automatic deferred rewrite
    rule flushing on save.
  - Added semantic brand color pickers (headings/names, text, muted text, borders/dividers, section banner background
    and text) alongside existing link/button colors, wired cleanly into `Deactivator` and `Uninstaller`.
  - Added a syntax-highlighted **Custom CSS** editor (`ccwp_custom_css`, powered by WordPress's built-in CodeMirror),
    safely sanitized and appended after plugin styles and `:root` tokens via `wp_add_inline_style()`.
- **Theme-agnostic frontend & block theme compatibility:**
  - Scoped all resets (`box-sizing`, heading pseudo-elements, responsive images) inside `.ccwp-main` so they never leak
    into the host theme's header or footer.
  - Replaced hardcoded black/grey colors with theme-inheriting CSS custom properties (`inherit` and
    `color-mix(in srgb, currentColor ...)`) and block-theme-aware container widths
    (`var(--wp--style--global--wide-size, 1240px)`), while preserving backward-compatible token aliases.
  - Added classic + block theme header/footer rendering (`View::renderHeader()` / `View::renderFooter()`) and block
    template override detection in `FrontendController::themeHasTemplate()`, verified on both `curtain-call` and
    Twenty Twenty-Five.

### Phase 6 — WordPress.org Plugin Directory readiness *(completed)*

- Added a WordPress.org-compliant `readme.txt` (Short Description, FAQ, Screenshots, Changelog, Upgrade Notice, MIT
  license, and Source Code & Third-Party Libraries disclosures for Font Awesome Free, Illuminate Collections, and
  Carbon).
- Renamed the product to **Curtain Call** everywhere it's safe: plugin header, admin menu, docs, agent config,
  `CCWP_PLUGIN_NAME` style handle, `package.json` name, and release ZIP file name (`curtaincall-<version>.zip`).
- Switched the text domain to `curtain-call` (the expected WordPress.org slug) and renamed the compiled assets from
  `curtain-call-wp-*` to `curtain-call-*`.
- Kept the folder `CurtainCallWP` and entry file `CurtainCallWP.php` so hattricktheatre.com updates in place
  without deactivating. These change together at WordPress.org submission.
- Ran the official **WordPress Plugin Check (PCP 2.2.0)** and resolved all errors and code warnings:
  - Replaced `CCWP_TEXT_DOMAIN` constant with literal text domain strings in all i18n calls and removed the deprecated
    `load_plugin_textdomain()` call.
  - Standardized direct-access `ABSPATH` guards across `functions.php` and all `views/**/*.php`.
  - Refactored all database queries (`RelationsRestController`, `HasCastAndCrew`, `HasProductions`, `Migrator`,
    `Uninstaller`) to use inline `$wpdb->prepare()` with `%i` identifiers and `get_posts()` where appropriate.
  - Added `/* translators: */` comments, replaced `rand()` with `wp_rand()`, passed explicit `$in_footer` to
    `wp_enqueue_script()`, escaped exception messages and metabox nonces (`wp_kses()`), sanitized `$_POST` relation
    arrays with `map_deep()`, and prefixed frontend template globals with `$ccwp_`.
- Updated `scripts/exclude-from.txt` (ships `readme.txt` + `composer.json` with production `vendor/`, excludes
  `README.md` and dev files) and added `docs/wordpress-org-submission.md` covering final slug/username steps and SVN
  icon/banner/screenshot specs.
