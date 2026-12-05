# Curtain Call Documentation

Curtain Call is a WordPress plugin for theatre companies to manage **Productions** and **Cast & Crew**, link people to
the shows they worked on, and customize how everything looks without being locked into a single theme.

## Guides

### Development (`docs/development/`)

- **[Local Setup](development/setup.md)** — prerequisites, Docker WordPress stack (`wpsite.test`), `.env`, phpMyAdmin,
  Mailpit, Xdebug, and helper scripts.
- **[Project Structure](development/project-structure.md)** — what every folder in the repository does, and which
  directories are source vs. compiled output.
- **[Tooling & Packaging](development/tooling.md)** — Composer, Mago (PHP lint/format/analysis), Node/npm, ESLint,
  TypeScript, and building distributable plugin ZIPs.

### Technical Reference

- **[Architecture](architecture.md)** — plugin bootstrap, Controllers, Models & Traits, DTOs, Views, REST API, and how
  Gutenberg + Classic Editor stay compatible.
- **[Database Design](database.md)** — custom post types, taxonomy, post meta keys, options, lifecycle hooks, and the
  `ccwp_castandcrew_production` pivot table.
- **[Customization & Theming](customization.md)** — Settings page branding options, `--ccwp-*` CSS custom properties,
  custom CSS, and theme template overrides.
- **[WordPress.org Submission Checklist](wordpress-org-submission.md)** — pre-submission slug/username steps, Plugin
  Check verification command, and required SVN icon/banner/screenshot specs.
- **[Modernization Roadmap](roadmap.md)** — completed modernization phases (Node 26, TypeScript 6, `@wordpress/scripts`
  Webpack, PHP 8.3+, theme-agnostic frontend, WordPress.org readiness).
- **[Admin Editor UX & Testing Plan](admin-ux-and-testing-plan.md)** — planned Gutenberg + Classic Editor UX overhaul,
  control fixes, and `tests/js/` (Jest + Testing Library) + `tests/php/` (PHPUnit) test setup.
