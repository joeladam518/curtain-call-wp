---
name: local-wp-dev
description: >-
  Start, inspect, debug, or reset the local Docker WordPress development environment for CurtainCallWP (wpsite.test,
  MariaDB, phpMyAdmin, Mailpit, Xdebug). Use when setting up local dev, troubleshooting containers, running commands
  inside the WordPress container, or refreshing Composer/assets locally. Not for packaging production release ZIPs.
---

# Local WordPress development

Use this workflow to boot, run commands in, or troubleshoot the local Docker WordPress stack. See
`docs/development/setup.md` for full first-time onboarding details.

## Stack overview

| Service | Container | URL / Port |
|---|---|---|
| WordPress + Apache + Xdebug | `wpsite_code` (`wpsite.test`) | `http://wpsite.test` (`APP_PORT`, default `80`) |
| MariaDB | `wpsite_db` | `localhost:${DB_PORT:-3306}` |
| phpMyAdmin | `wpsite_phpmyadmin` | `http://localhost:${PHP_MYADMIN_PORT:-8080}` |
| Mailpit | `wpsite_mailpit` | SMTP `1025`, UI `http://localhost:8025` |

Mounts in `docker-compose.yml`:
- `./` → `/var/www/html/wp-content/plugins/CurtainCallWP` (anonymous volumes mask `.wordpress`, `node_modules`, `.git`)
- `./dev/theme` → `/var/www/html/wp-content/themes/curtain-call`
- `./dev/mu-plugins` → `/var/www/html/wp-content/mu-plugins`

## First-time setup

1. Copy `.env.example` to `.env` and fill in `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.
2. Ensure `/etc/hosts` contains `127.0.0.1 wpsite.test`.
3. Install PHP and JS dependencies and build dev assets:
   ```bash
   nvm use
   composer install
   npm install
   npm run dev
   ```
4. Create the WordPress bind-mount directory and start the containers:
   ```bash
   mkdir -p .wordpress
   docker compose up -d --build
   ```
5. Open `http://wpsite.test` — first boot automatically runs `docker/wp-setup.sh` (WP-CLI) to install WordPress
   (`admin` / `password` / `admin@example.com`), activate **CurtainCallWP** and `curtain-call`, create **Home** &
   **Blog** pages, and wire the **Primary** menu (**Home**, **Blog**, **Productions**, **Talent**). *(You can also run
   `bash scripts/setup_local.sh` after steps 1–2.)*

## Common tasks

- **Run a command inside the plugin directory in the container**:
  ```bash
  ./scripts/plugin.sh "composer dumpautoload"
  ```
- **Refresh Composer autoloader locally**:
  ```bash
  composer dumpautoload
  ```
- **Rebuild frontend/admin assets (dev mode with sourcemaps)**:
  ```bash
  npm run dev
  ```
- **Clear compiled assets in `assets/`**:
  ```bash
  ./scripts/clear-built-assets.sh
  ```
- **Inspect logs**:
  ```bash
  docker compose logs -f wpsite.test
  ```

## Verify

1. `docker compose ps` shows `wpsite_code`, `wpsite_db`, `wpsite_phpmyadmin`, and `wpsite_mailpit` running.
2. `http://wpsite.test` loads WordPress without PHP errors.
3. **Productions**, **Cast and Crew**, and the top-level **Curtain Call WP** settings menu appear in wp-admin and load cleanly.
