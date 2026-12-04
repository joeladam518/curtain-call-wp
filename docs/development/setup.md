# Local Development Setup

This guide gets CurtainCallWP running locally inside a Docker-based WordPress site at `http://wpsite.test`.

## Prerequisites

- **Docker** (Docker Desktop or OrbStack with `docker compose`)
- **Node.js 26+** and **npm** (run `nvm use` at the repo root to switch to the version in `.nvmrc`)
- **PHP 8.3+** and **Composer 2** locally (or run Composer inside the WordPress container via `./scripts/plugin.sh`)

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
   nvm use
   composer install
   npm install
   npm run dev
   ```

4. **Create the WordPress bind-mount directory and boot Docker:**
   ```bash
   mkdir -p .wordpress
   docker compose up -d --build
   ```

5. **Open WordPress:**
   - The container entrypoint automatically runs `docker/wp-setup.sh` via WP-CLI on first boot: installs WordPress,
     creates the `admin` user (`password` / `admin@example.com`), activates **CurtainCallWP** and the **Curtain Call
     Basic** theme (`dev/theme/`), creates **Home** and **Blog** pages, and configures the **Primary** menu (**Home**,
     **Blog**, **Productions**, **Talent**).
   - Visit `http://wpsite.test` (admin at `http://wpsite.test/wp-admin`).

You can also run `bash scripts/setup_local.sh` after creating `.env` and updating `/etc/hosts` to automate steps 3–5.

## Local services

`docker-compose.yml` starts four containers on the `wpdev` bridge network:

| Service | Container | URL / Port | Purpose |
|---|---|---|---|
| `wpsite.test` | `wpsite_code` | `http://wpsite.test` (`APP_PORT`, default `80`) | WordPress + Apache + Composer + Xdebug |
| `mariadb` | `wpsite_db` | `localhost:${DB_PORT:-3306}` | WordPress database (persisted in Docker named volume `mariadb`) |
| `myadmin` | `wpsite_phpmyadmin` | `http://localhost:${PHP_MYADMIN_PORT:-8080}` | Web UI for inspecting tables (including `ccwp_castandcrew_production`) |
| `mailpit` | `wpsite_mailpit` | SMTP `1025`, UI `http://localhost:8025` | Captures all outgoing WordPress emails via `dev/mu-plugins/mailpit-config.php` |

### Docker volume mounts

- `./.wordpress` → `/var/www/html` (WordPress core & uploads, gitignored)
- `./` → `/var/www/html/wp-content/plugins/CurtainCallWP` (with anonymous volume masks hiding `.wordpress`,
  `node_modules`, and `.git` inside the container)
- `./dev/theme` → `/var/www/html/wp-content/themes/curtain-call` (basic test theme)
- `./dev/mu-plugins` → `/var/www/html/wp-content/mu-plugins` (Mailpit SMTP hook)
- `./xdebug.ini` → `/usr/local/etc/php/conf.d/xdebug.ini`

## Debugging with Xdebug

Xdebug is pre-installed in `docker/Dockerfile` and configured via `xdebug.ini`:

- **Port:** `9003`
- **Client host:** `host.docker.internal`
- **IDE key:** `PHPSTORM`
- **Server name:** `docker` (`PHP_IDE_CONFIG='serverName=docker'`)

In PhpStorm or VS Code, map the server path `/var/www/html/wp-content/plugins/CurtainCallWP` to your local repository
root and listen on port `9003`.

WordPress debug constants (`WP_DEBUG_LOG`, `WP_DEBUG_DISPLAY`, `SCRIPT_DEBUG`, `SAVEQUERIES`) are enabled in
`docker-compose.yml`.

## Helper scripts (`scripts/`)

| Script | What it does |
|---|---|
| `scripts/build.sh [version]` | Builds production PHP + JS assets and packages `curtaincallwp.zip` (or `curtaincallwp-<version>.zip`) |
| `scripts/plugin.sh "<cmd>"` | Runs a shell command inside the WordPress container's plugin directory |
| `scripts/mago.sh <args>` | Runs `vendor/bin/mago` against `mago.toml` from anywhere in the repo |
| `scripts/clear-built-assets.sh` | Empties `assets/{admin,fonts,frontend}` and recreates their `.gitignore` files |
| `scripts/clearcache.sh` | Refreshes Composer autoload files |
| `scripts/clear-public.sh` | Cleans generated public assets |
| `scripts/update.sh` | Reinstalls dependencies and rebuilds dev assets |
