---
name: build-and-release
description: >-
  Run all PHP and TypeScript quality checks, build production assets, bump plugin versions, and package a distributable
  CurtainCallWP ZIP archive. Use when preparing a build, verifying code quality before commit, or cutting a release. Not
  for local Docker container troubleshooting.
---

# Build & release CurtainCallWP

Follow this checklist to verify code quality, build production assets, and package the plugin ZIP.

## 1. Run quality checks

Run both PHP (Mago) and TypeScript/JS checks from the repo root:

```bash
# PHP (Mago)
composer lint
composer analyze
composer guard

# TypeScript & ESLint
npm run checkcode
```

To auto-fix formatting/lint issues:
- PHP: `composer format && composer lint:fix`
- JS/TS: `npm run lint:fix`

## 2. Bump version (releases only)

Keep the version number in sync across both files:
1. `CurtainCall.php` — `Version:` plugin header **and** `CCWP_PLUGIN_VERSION` constant
2. `readme.txt` — `Stable tag:` header (must match `CurtainCall.php`)
3. `package.json` — `"version"`
4. Check `CCWP_DEBUG` in `CurtainCall.php` (follows `WP_DEBUG`, never hardcoded `true`)

## 3. Build production assets & package ZIP

Run the packaging script from the repo root:

```bash
# Unversioned archive: curtaincallwp.zip
bash scripts/build.sh

# Versioned archive: curtaincallwp-0.8.0.zip
bash scripts/build.sh 0.8.0
```

What `scripts/build.sh` does:
1. Activates `.nvmrc` via `nvm use` (when available locally), runs `composer run build` (`--no-dev --optimize-autoloader`), and runs `npm install`.
2. Runs `composer dumpautoload --no-dev --optimize` and `npm run build`.
3. Uses `rsync` with `scripts/exclude-from.txt` to stage clean plugin files from the repo root into `CurtainCallWP/`, sets permissions (`755` dirs / `644` files), and creates the `.zip`.

> **Note:** After running `scripts/build.sh`, `vendor/` has `--no-dev` packages (so Mago won't be installed). Run
> `composer install` to restore dev tools before continuing development.

## 4. Verify the ZIP

Inspect the generated archive before releasing:

```bash
unzip -l curtaincallwp*.zip | head -n 60
```

Confirm:
- Top-level directory inside the ZIP is `CurtainCallWP/` (required plugin slug).
- Compiled assets exist under `CurtainCallWP/assets/admin/` and `CurtainCallWP/assets/frontend/`.
- `CurtainCallWP/CurtainCall.php`, `CurtainCallWP/readme.txt`, `CurtainCallWP/LICENSE`, `CurtainCallWP/composer.json`,
  and `CurtainCallWP/vendor/autoload.php` exist.
- Dev-only files (`mago.toml`, `functions-dev.php`, `README.md`, `.agents/`, `.claude/`, `resources/`, `scripts/`) are
  **not** included.

## Releases via GitHub Actions

Pushing a `v*.*.*` tag triggers `.github/workflows/release.yml`, which builds `curtaincallwp-<version>.zip` and creates a draft prerelease on GitHub. Never run `git tag` or `git push` yourself unless Joel explicitly asks.
