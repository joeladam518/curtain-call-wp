# Tooling, Linting & Packaging

CurtainCallWP runs both PHP tooling (`composer.json` + Mago) and frontend tooling (`package.json` + TypeScript +
ESLint) from the **repository root**.

## PHP: Composer & Mago

### Dependencies (`composer.json`)

| Package | Role |
|---|---|
| `illuminate/collections` | Fluent collection utilities (`collect(...)`, `Arr`) used in models and controllers |
| `nesbot/carbon` | Immutable date handling (`CarbonImmutable`) for show dates and chronological state |
| `carthage-software/mago` *(dev)* | Fast Rust-based PHP formatter, linter, static analyzer, and guard |
| `php-stubs/wordpress-stubs` *(dev)* | WordPress core stubs for Mago static analysis |
| `symfony/var-dumper` *(dev)* | `dump()` / `dd()` debugging helpers in local development |

### Autoloading

- **PSR-4:** `CurtainCall\` → `CurtainCall/`
- **Global files:** `functions.php` (always), `functions-dev.php` (dev only)

Run `composer dumpautoload` if you add or move files and autoloading gets stale.

### Mago commands & standards

CurtainCallWP uses **PSR-12 with 4 spaces** (configured in `mago.toml`), **not** WordPress's tab-indented PHP
coding style, while still enabling Mago's WordPress linter integration (`integrations = ["WordPress"]`).

```bash
composer format        # Format all PHP files (PSR-12, 4 spaces, 120-char width)
composer lint          # Run Mago linter
composer lint:fix      # Auto-fix lint issues
composer analyze       # Run Mago static analyzer
composer analyze:fix   # Auto-fix analyzer issues
composer guard         # Run architectural guard checks
composer build         # Production install (--no-dev --optimize-autoloader)
```

You can also invoke Mago via `./scripts/mago.sh <command>` (e.g., `./scripts/mago.sh lint`).

> **Note:** `composer.json` includes `php-stubs/wordpress-stubs` and `mago.toml` includes
> `stubs/wordpress-constants.php` so Mago static analysis resolves WordPress core symbols anywhere without
> needing a live `.wordpress/` mount.

## JavaScript / TypeScript & CSS

All npm commands run from the **repository root**.

```bash
npm run dev            # One-shot development build (unminified, sourcemaps)
npm run start          # Watch mode development build
npm run hot            # HMR dev server (React Fast Refresh + live CSS HMR on localhost:8887; requires SCRIPT_DEBUG)
npm run build          # Production build (minified + RTL CSS + .asset.php manifests)
npm run typecheck      # Runs tsc on both tsconfig.node.json and tsconfig.web.json
npm run lint           # Runs ESLint 10 (eslint.config.ts); lint:fix auto-fixes
npm run checkcode      # Runs lint + typecheck
```

### Build pipeline (`@wordpress/scripts` + Webpack)

- **Config:** `webpack.config.ts` extends `@wordpress/scripts/config/webpack.config` and is executed natively on Node
  26 by `scripts/webpack.ts` (no `ts-node` required).
- **Outputs (`assets/`):**
  - 3 React bundles (`admin/curtain-call-wp-castcrew-metaboxes.js`, `admin/curtain-call-wp-production-metaboxes.js`,
    `admin/curtain-call-wp-sidebar.js`)
  - 3 CSS bundles + RTL variants (`admin/curtain-call-wp-admin.css`, `frontend/curtain-call-wp-frontend.css`,
    `frontend/fontawesomefree.css`) processed with `postcss-import`, `postcss-nesting`, `postcss-custom-media`,
    `autoprefixer`, and `cssnano` (in production)
  - Auto-generated `.asset.php` dependency and version manifests loaded in PHP via `CurtainCall\Support\Asset::manifest()`
  - Referenced FontAwesome `.woff2` fonts extracted automatically into `assets/fonts/`
- `webpack-remove-empty-scripts` strips empty `.js` stubs from CSS-only entries while preserving `.asset.php` manifests.

### TypeScript configuration

Type checking is split into two referenced projects in `tsconfig.json`:

- `tsconfig.web.json` — browser/React/Gutenberg code under `resources/js/` (strict mode, `noImplicitAny`, `@js`/`@styles`/`@images` aliases).
- `tsconfig.node.json` — Node build and tooling scripts (root `*.ts` scripts).

### Code style rules

- **Indentation:** 4 spaces (enforced by `.editorconfig`, `mago.toml`, and `eslint.config.ts`). Never tabs.
- **Line length:** 120 characters max.
- **TypeScript/JS:** single quotes, double quotes in JSX, semicolons, `1tbs` braces, trailing commas on multiline
  constructs, no `console.log`.

## Building & releasing the plugin ZIP

### Local build

```bash
bash scripts/build.sh          # Output: curtaincallwp.zip
bash scripts/build.sh 0.8.0    # Output: curtaincallwp-0.8.0.zip
```

`scripts/build.sh` runs:
1. Activates `.nvmrc` via `nvm use` (when available locally), runs `composer run build` (`--no-dev --optimize-autoloader`), and runs `npm install`.
2. Runs `composer dumpautoload --no-dev --optimize` and `npm run build`.
3. `rsync`s clean runtime files from the repo root to a staging `CurtainCallWP/` folder using `scripts/exclude-from.txt`.
4. Normalizes permissions (`755` directories, `644` files), zips `CurtainCallWP/`, and removes the staging folder.

> **After running `scripts/build.sh`:** restore Composer dev tools (Mago, stubs, var-dumper) with `composer install`.

### GitHub Actions release workflow

`.github/workflows/release.yml` runs automatically when a `v*.*.*` git tag is pushed:
- Installs PHP and Node via `.github/actions/php_install` and `.github/actions/node_install`.
- Runs `./scripts/build.sh` with `VERSION` set from the tag.
- Uploads `curtaincallwp-<version>.zip` to a draft GitHub prerelease with generated release notes.
