# Local Development Setup

This guide gets CurtainCallWP running locally inside a Docker-based WordPress site at `http://wpsite.test`.

## Prerequisites

- **Docker** (Docker Desktop or OrbStack with `docker compose`)
- **Node.js 26+** and **npm** (for building admin/frontend assets and running TypeScript scripts)
- **PHP 8.1+** and **Composer 2** locally (or run Composer inside the WordPress container via `./scripts/plugin.sh`)

> **Target upgrade:** The plugin currently requires PHP 8.1+ in `plugin/composer.json` and `docker/Dockerfile`, with a
> planned bump to WordPress's recommended **PHP 8.3+** baseline (see [Roadmap](../roadmap.md)).

## First-time setup

1. **Create `.env` from the template:**
   ```bash
   cp .env.example .env
   ```
   Fill in `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`:
   ```dotenv
   APP_SERVICE=wpsite.test
   APP_PORT=80

   DB_HOST=mariadb
   DB_PORT=3306
   DB_DATABASE=curtaincall
   DB_USERNAME=wordpress
   DB_PASSWORD=secret

   PHP_MYADMIN_PORT=8080
   ```

2. **Map the local hostname** by adding this line to `/etc/hosts`:
   ```text
   127.0.0.1 wpsite.test
   ```

3. **Install dependencies and build dev assets:**
   ```bash
   cd plugin && composer install && cd ..
   npm install
   npm run dev
   ```

4. **Create bind-mount directories and boot Docker:**
   ```bash
   mkdir -p .wordpress .mariadb
   docker compose up -d --build
   ```

5. **Finish WordPress setup:**
   - Visit `http://wpsite.test` and complete the WordPress installer.
   - In wp-admin, go to **Plugins** and activate **CurtainCallWP**.
   - Optional: activate the minimal dev theme (`curtain-call`, mounted from `dev/theme/`) under **Appearance → Themes**.

> **Note on `scripts/setup_local.sh`:** The legacy setup script calls `composer install` from the repo root, whereas
> `composer.json` lives in `plugin/`. Until that script is updated, run step 3 above directly.

## Local services

`docker-compose.yml` starts four containers on the `wpdev` bridge network:

| Service | Container | URL / Port | Purpose |
|---|---|---|---|
| `wpsite.test` | `wpsite_code` | `http://wpsite.test` (`APP_PORT`, default `80`) | WordPress + Apache + Composer + Xdebug |
| `mariadb` | `wpsite_db` | `localhost:${DB_PORT:-3306}` | WordPress database (persisted in `.mariadb/`) |
| `myadmin` | `wpsite_phpmyadmin` | `http://localhost:${PHP_MYADMIN_PORT:-8080}` | Web UI for inspecting tables (including `ccwp_castandcrew_production`) |
| `mailpit` | `wpsite_mailpit` | SMTP `1025`, UI `http://localhost:8025` | Captures all outgoing WordPress emails via `dev/mu-plugins/mailpit-config.php` |

### Docker volume mounts

- `./.wordpress` → `/var/www/html` (WordPress core & uploads, gitignored)
- `./plugin` → `/var/www/html/wp-content/plugins/CurtainCallWP` (live plugin code)
- `./dev/theme` → `/var/www/html/wp-content/themes/curtain-call` (basic test theme)
- `./dev/mu-plugins` → `/var/www/html/wp-content/mu-plugins` (Mailpit SMTP hook)
- `./xdebug.ini` → `/usr/local/etc/php/conf.d/xdebug.ini`

## Debugging with Xdebug

Xdebug is pre-installed in `docker/Dockerfile` and configured via `xdebug.ini`:

- **Port:** `9003`
- **Client host:** `host.docker.internal`
- **IDE key:** `PHPSTORM`
- **Server name:** `docker` (`PHP_IDE_CONFIG='serverName=docker'`)

In PhpStorm or VS Code, map the server path `/var/www/html/wp-content/plugins/CurtainCallWP` to your local `plugin/`
folder and listen on port `9003`.

WordPress debug constants (`WP_DEBUG_LOG`, `WP_DEBUG_DISPLAY`, `SCRIPT_DEBUG`, `SAVEQUERIES`) are enabled in
`docker-compose.yml`.

## Helper scripts (`scripts/`)

| Script | What it does |
|---|---|
| `scripts/build.sh [version]` | Builds production PHP + JS assets and packages `curtaincallwp.zip` (or `curtaincallwp-<version>.zip`) |
| `scripts/plugin.sh "<cmd>"` | Runs a shell command inside the WordPress container's plugin directory |
| `scripts/mago.sh <args>` | Runs `plugin/vendor/bin/mago` against `plugin/mago.toml` from anywhere in the repo |
| `scripts/clear-built-assets.sh` | Empties `plugin/assets/{admin,fonts,frontend}` and recreates their `.gitignore` files |
| `scripts/clearcache.sh` | Refreshes Composer autoload files |
| `scripts/clear-public.sh` | Cleans generated public assets |
| `scripts/update.sh` | Reinstalls dependencies and rebuilds dev assets |
