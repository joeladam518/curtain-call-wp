# AGENTS.md

CurtainCallWP is a WordPress plugin that lets theatre companies publish their **Productions** and **Cast & Crew** and
link them together so visitors can see who worked on which show.

**Product principles**

- **Theme-agnostic & brandable**: frontend styles and templates work with any WordPress theme; theatre companies can
  customize brand colors, add custom CSS from the Settings page, or override templates in their theme.
- **Current + backward compatible**: keep Gutenberg (block editor) support first-class while preserving Classic Editor
  compatibility wherever practical.
- **Standards**: follow modern WordPress best practices, except **4 spaces** everywhere (never tabs) and **PSR-12** for
  PHP (via Mago) rather than WordPress's tab-indented PHP style. Prefer TypeScript over JavaScript, including build
  scripts (run natively on Node 26+).

## Commands

Run frontend commands from the repo root, and Composer/Mago commands from `plugin/` (or via `./scripts/mago.sh`).

```bash
# Frontend (repo root, Node 26+)
npm run dev                  # one-shot dev build with sourcemaps (@wordpress/scripts Webpack)
npm run start                # watch mode dev build
npm run hot                  # HMR dev server (React Fast Refresh + CSS HMR on localhost:8887)
npm run build                # production build (minified + RTL + .asset.php)
npm run typecheck            # tsc on tsconfig.node.json + tsconfig.web.json
npm run lint                 # ESLint 10 (eslint.config.ts, lint:fix auto-fixes)
npm run checkcode            # lint + typecheck

# PHP (from plugin/)
cd plugin
composer format              # Mago auto-format (PSR-12, 4 spaces)
composer lint                # Mago lint (lint:fix auto-fixes)
composer analyze             # Mago static analysis (analyze:fix auto-fixes)
composer guard               # Mago architectural guard
composer build               # production vendor install (--no-dev --optimize-autoloader)

# Packaging & local Docker
bash scripts/build.sh        # builds curtaincallwp.zip (optional version arg: scripts/build.sh 0.8.0)
./scripts/plugin.sh "<cmd>"  # run a command inside the WordPress container's plugin dir
```

## Working here

- Never run `git commit`, `git push`, or `git tag`. Stop after making and verifying changes — Joel commits.
- Don't run `git stash`, `git checkout .`, or `git clean`. Revert only files you changed, by path.
- Don't hand-format PHP; run Mago (`cd plugin && composer format`).
- Never edit compiled files under `plugin/assets/` directly — edit `resources/` and rebuild.
- Always keep the plugin directory slug `CurtainCallWP`, text domain `curtain-call-wp` (`CCWP_TEXT_DOMAIN`), and
  leading-underscore meta prefixes (`_ccwp_production_`, `_ccwp_cast_crew_`).
- When adding a plugin option in `SettingsController`, also update `Deactivator::run()` and `Uninstaller::run()`.
- When adding or changing a CPT field, update both the Gutenberg REST meta path (`InitController`) and the Classic
  Editor metabox save path (`Admin*MetaboxController`).

## Where things are

| Area | Location | Notes |
|---|---|---|
| Plugin entry | `plugin/CurtainCallWP.php` | Constants (`CCWP_PLUGIN_VERSION`, `CCWP_TEXT_DOMAIN`, `CCWP_DEBUG`), lifecycle & boot |
| PHP source | `plugin/CurtainCall/` | PSR-4 namespace `CurtainCall\`: `Controllers/`, `Models/`, `Data/`, `LifeCycle/`, `Support/`, `Exceptions/` |
| PHP templates | `plugin/views/` | `admin/` (metabox mounts, settings fields) and `frontend/` (single & archive views) |
| Frontend source | `resources/js/`, `resources/styles/` | TypeScript/React (`@wordpress/*`), PostCSS (`--ccwp-*` variables) |
| Compiled assets | `plugin/assets/` | Generated output (`admin/`, `frontend/`, `fonts/`) — do not edit directly |
| Local WP dev | `docker/`, `dev/`, `docker-compose.yml` | `wpsite.test`, MariaDB, phpMyAdmin, Mailpit, Xdebug, dev theme & mu-plugins |
| Scripts | `scripts/` | Build ZIP (`build.sh`), Mago wrapper (`mago.sh`), container exec (`plugin.sh`), cleanup scripts |

- **Database**: two CPTs (`ccwp_production`, `ccwp_cast_and_crew`), one taxonomy (`ccwp_production_seasons`), post meta
  (`_ccwp_production_*`, `_ccwp_cast_crew_*`), and a custom pivot table `{prefix}ccwp_castandcrew_production` linking
  productions and people with `type` (`cast` / `crew`), `role`, and `custom_order`.
- **REST API**: namespace `ccwp/v1` (`RelationsRestController`) — `POST`/`DELETE /relations`,
  `GET /relations/cast-crew`, `GET /relations/productions` (all require `edit_posts`).
- **Modular rules** in `.agents/rules/` load automatically by file path: `php.md`, `typescript.md`, `styling.md`,
  `editors.md`.
- **Skills** in `.agents/skills/`: `local-wp-dev`, `build-and-release`, `add-plugin-setting`, `db-migration`,
  `update-agent-config` (keeps `.agents/` and `.claude/` working in both Antigravity and Claude Code).
- **Subagent**: `convention-reviewer` checks a diff for hand-synced partners and rules linters can't see (paired in
  `.agents/agents/` and `.claude/agents/`).
- **Docs**: `docs/README.md` indexes `docs/development/` (`setup.md`, `project-structure.md`, `tooling.md`),
  `docs/architecture.md`, `docs/database.md`, `docs/customization.md`, and `docs/roadmap.md`.
