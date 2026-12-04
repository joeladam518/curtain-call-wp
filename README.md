# CurtainCallWP

A free WordPress plugin for theatre companies to showcase their **Productions** and **Cast & Crew** — and link them
together so visitors can browse who appeared in or worked on every show.

## Features

- **Productions directory (`/productions`):** Automatically organizes shows into **Now Showing**, **Upcoming**, and
  **Past** sections with posters, smart date ranges, show times, venues, Seasons taxonomy, and **Get Tickets** buttons.
- **Cast & Crew directory (`/cast-and-crew`):** Alphabetical A–Z directory with headshots, bios, titles, hometowns, fun
  facts, social links, and a full list of every production they've been part of.
- **Many-to-many credits:** Link cast and crew members to productions with custom roles (character names or crew
  positions), type (`cast` or `crew`), and billing order.
- **Gutenberg & Classic Editor support:** Manage details and credits natively in the WordPress Block Editor (sidebar
  panel and bottom drawer) or in the Classic Editor via metaboxes.
- **Theme-agnostic & customizable:** Designed to work cleanly with any WordPress classic or block theme (light or dark).
  Customize brand colors and add Custom CSS from the **Curtain Call WP** admin menu, override `--ccwp-*` CSS custom
  properties, or drop custom templates into your theme.

## Requirements

- **WordPress:** 6.9+
- **PHP:** 8.3+ *(matches WordPress's official PHP recommendation)*

## Installation

1. Download the latest `curtaincallwp-*.zip` from the [GitHub Releases](https://github.com/joeladam518/CurtainCallWP/releases)
   page (or build it locally with `bash scripts/build.sh`).
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate **CurtainCallWP**.
4. Configure defaults, brand colors, and optional Custom CSS under the **Curtain Call WP** admin menu.

> **WordPress.org Plugin Directory:** CurtainCallWP is being prepared for free distribution on the official
> WordPress.org Plugin Directory.

## Customization

- **Settings page:** Set a fallback ticket URL, override brand colors, and add Custom CSS under the **Curtain Call WP**
  admin menu (`wp-admin/admin.php?page=ccwp-settings`).
- **CSS variables:** Override `--ccwp-*` tokens (colors, spacing, breakpoints) in **Appearance → Customize → Additional
  CSS** or a child theme.
- **Theme templates:** Copy any template from `views/frontend/` (`single-ccwp_production.php`,
  `archive-ccwp_production.php`, `single-ccwp_cast_and_crew.php`, `archive-ccwp_cast_and_crew.php`) into your theme to
  override the layout.

See [docs/customization.md](docs/customization.md) for the full list of CSS tokens and template override names.

## Development

### Quick start

1. Copy `.env.example` to `.env` and set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.
2. Add `127.0.0.1 wpsite.test` to `/etc/hosts`.
3. Install dependencies and build dev assets:
   ```bash
   nvm use
   composer install
   npm install
   npm run dev
   ```
4. Start the local Docker WordPress stack:
   ```bash
   mkdir -p .wordpress
   docker compose up -d --build
   ```
5. Open `http://wpsite.test` — first boot automatically installs WordPress (`admin` / `password`), activates
   **CurtainCallWP** and the dev theme, and creates the starter pages and navigation menu. *(Or run
   `bash scripts/setup_local.sh` after step 2 to automate steps 3–4.)*

phpMyAdmin runs at `http://localhost:${PHP_MYADMIN_PORT:-8080}` and Mailpit at `http://localhost:8025`.

### Common commands

```bash
# Frontend (repo root)
npm run dev                  # One-shot development build (sourcemaps)
npm run start                # Watch mode development build
npm run hot                  # HMR dev server (React Fast Refresh + live CSS reload)
npm run build                # Production asset build (minified)
npm run typecheck            # TypeScript checks (node + web)
npm run lint                 # ESLint 10 (lint:fix auto-fixes)
npm run checkcode            # Lint + typecheck

# PHP
composer format              # Mago PSR-12 formatter (4 spaces)
composer lint                # Mago linter
composer analyze             # Mago static analyzer
composer guard               # Mago guard

# Package plugin ZIP (repo root)
bash scripts/build.sh        # Output: curtaincallwp.zip
bash scripts/build.sh 0.8.0  # Output: curtaincallwp-0.8.0.zip
```

## Documentation

Full developer and architecture docs live in [`docs/`](docs/README.md):

- [Local Development Setup](docs/development/setup.md)
- [Project Structure](docs/development/project-structure.md)
- [Tooling, Linting & Packaging](docs/development/tooling.md)
- [Architecture](docs/architecture.md)
- [Database Design](docs/database.md)
- [Customization & Theming](docs/customization.md)
- [Modernization Roadmap](docs/roadmap.md)

## License

MIT — see [LICENSE](LICENSE).
