# Tooling, Linting & Packaging

CurtainCallWP separates PHP tooling (`plugin/composer.json` + Mago) from frontend tooling (root `package.json` +
TypeScript + ESLint).

## PHP: Composer & Mago

All Composer commands run from the **`plugin/`** directory.

### Dependencies (`plugin/composer.json`)

| Package | Role |
|---|---|
| `illuminate/collections` | Fluent collection utilities (`collect(...)`, `Arr`) used in models and controllers |
| `nesbot/carbon` | Immutable date handling (`CarbonImmutable`) for show dates and chronological state |
| `carthage-software/mago` *(dev)* | Fast Rust-based PHP formatter, linter, static analyzer, and guard |
| `symfony/var-dumper` *(dev)* | `dump()` / `dd()` debugging helpers in local development |

### Autoloading

- **PSR-4:** `CurtainCall\` → `plugin/CurtainCall/`
- **Global files:** `plugin/functions.php` (always), `plugin/functions-dev.php` (dev only)

Run `cd plugin && composer dumpautoload` if you add or move files and autoloading gets stale.

### Mago commands & standards

CurtainCallWP uses **PSR-12 with 4 spaces** (configured in `plugin/mago.toml`), **not** WordPress's tab-indented PHP
coding style, while still enabling Mago's WordPress linter integration (`integrations = ["WordPress"]`).

```bash
cd plugin
composer format        # Format all PHP files (PSR-12, 4 spaces, 120-char width)
composer lint          # Run Mago linter
composer lint:fix      # Auto-fix lint issues
composer analyze       # Run Mago static analyzer
composer analyze:fix   # Auto-fix analyzer issues
composer guard         # Run architectural guard checks
composer build         # Production install (--no-dev --optimize-autoloader)
```

You can also invoke Mago from the repo root via `./scripts/mago.sh <command>` (e.g., `./scripts/mago.sh lint`).

> **Note:** `plugin/mago.toml` includes `../.wordpress` so Mago can resolve WordPress core symbols during static
> analysis. Make sure your local WordPress install exists in `.wordpress/` for clean analysis results.

## JavaScript / TypeScript & CSS

All npm commands run from the **repository root**.

```bash
npm run dev            # Development build (unminified, sourcemaps)
npm run build          # Production build (minified)
npm run typecheck      # Runs tsc on both tsconfig.node.json and tsconfig.web.json
npm run lint           # Runs ESLint 10 (eslint.config.ts); lint:fix auto-fixes
npm run checkcode      # Runs lint + typecheck
```

### Current build pipeline & planned migration

- **Current:** Rollup (`rollup.config.ts`) + Babel + `@rollup/plugin-typescript` + `rollup-plugin-postcss` +
  `cp-fontawesome.ts`. Builds 3 React bundles (`castcrew-metaboxes`, `production-metaboxes`, `sidebar`) and 3 CSS
  bundles (`curtain-call-wp-admin.css`, `curtain-call-wp-frontend.css`, `fontawesomefree.css`) into `plugin/assets/`.
- **Planned (Phases 2–3):** Upgrade to **Node 26 LTS**, TypeScript 6/7, ESLint 10 (aligned with `joelhakerdotcom`), and
  migrate from Rollup to WordPress's recommended **`@wordpress/scripts` (Webpack)** with a `webpack.config.ts` so
  `.asset.php` dependency files are auto-generated. See [Roadmap](../roadmap.md).

### TypeScript configuration

Type checking is split into two referenced projects in `tsconfig.json`:

- `tsconfig.web.json` — browser/React/Gutenberg code under `resources/js/` (strict mode, `noImplicitAny`, `@js`/`@styles`/`@images` aliases).
- `tsconfig.node.json` — Node build and tooling scripts (root `*.ts` scripts).

### Code style rules

- **Indentation:** 4 spaces (enforced by `.editorconfig`, `plugin/mago.toml`, and `eslint.config.js`). Never tabs.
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
1. `composer run build` in `plugin/` (`--no-dev --optimize-autoloader`) and `npm install` at root.
2. `composer dumpautoload` and `npm run build`.
3. `rsync` from `plugin/` to a staging `CurtainCallWP/` folder using `scripts/exclude-from.txt`.
4. Copies root `LICENSE` and `README.md` into `CurtainCallWP/`.
5. Normalizes permissions (`755` directories, `644` files), zips `CurtainCallWP/`, and removes the staging folder.

> **After running `scripts/build.sh`:** restore Composer dev tools (Mago, var-dumper) with `cd plugin && composer install`.

### GitHub Actions release workflow

`.github/workflows/release.yml` runs automatically when a `v*.*.*` git tag is pushed:
- Installs PHP and Node via `.github/actions/php_install` and `.github/actions/node_install`.
- Runs `./scripts/build.sh` with `VERSION` set from the tag.
- Uploads `curtaincallwp-<version>.zip` to a draft GitHub prerelease with generated release notes.
