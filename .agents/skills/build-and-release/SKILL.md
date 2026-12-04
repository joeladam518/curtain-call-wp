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
# PHP (from plugin/ or via ./scripts/mago.sh)
cd plugin
composer lint
composer analyze
composer guard
cd ..

# TypeScript & ESLint
npm run typecheck
npm run lint
```

To auto-fix formatting/lint issues:
- PHP: `cd plugin && composer format && composer lint:fix`
- JS/TS: `npx eslint resources/js --fix` (or `npm run lint:fix` once configured)

## 2. Bump version (releases only)

Keep the version number in sync across all three files:
1. `plugin/CurtainCallWP.php` — `Version:` plugin header **and** `CCWP_PLUGIN_VERSION` constant
2. `package.json` — `"version"`
3. Check `CCWP_DEBUG` in `plugin/CurtainCallWP.php` (should not force cache-busting random versions in production releases)

## 3. Build production assets & package ZIP

Run the packaging script from the repo root:

```bash
# Unversioned archive: curtaincallwp.zip
bash scripts/build.sh

# Versioned archive: curtaincallwp-0.8.0.zip
bash scripts/build.sh 0.8.0
```

What `scripts/build.sh` does:
1. Runs `composer run build` in `plugin/` (`--no-dev --optimize-autoloader`) and `npm install` at repo root.
2. Runs `composer dumpautoload` in `plugin/` and `npm run build` at repo root.
3. Uses `rsync` with `scripts/exclude-from.txt` to stage clean plugin files into `CurtainCallWP/`, copies `LICENSE` and `README.md`, sets permissions (`755` dirs / `644` files), and creates the `.zip`.

> **Note:** After running `scripts/build.sh`, `plugin/vendor/` has `--no-dev` packages (so Mago won't be installed). Run
> `cd plugin && composer install` to restore dev tools before continuing development.

## 4. Verify the ZIP

Inspect the generated archive before releasing:

```bash
unzip -l curtaincallwp*.zip | head -n 60
```

Confirm:
- Top-level directory inside the ZIP is `CurtainCallWP/` (required plugin slug).
- Compiled assets exist under `CurtainCallWP/assets/admin/` and `CurtainCallWP/assets/frontend/`.
- `CurtainCallWP/vendor/autoload.php` exists.
- Dev-only files (`mago.toml`, `functions-dev.php`, `composer.json`, `.agents/`, `.claude/`, `resources/`, `scripts/`) are **not** included.

## Releases via GitHub Actions

Pushing a `v*.*.*` tag triggers `.github/workflows/release.yml`, which builds `curtaincallwp-<version>.zip` and creates a draft prerelease on GitHub. Never run `git tag` or `git push` yourself unless Joel explicitly asks.
