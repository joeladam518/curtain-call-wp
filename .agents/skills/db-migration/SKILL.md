---
name: db-migration
description: >-
  Safely create or update CurtainCallWP's custom WordPress database table ({prefix}ccwp_castandcrew_production) using
  versioned, idempotent migrations and dbDelta(). Use when adding/renaming/dropping columns, adding keys or indexes,
  backfilling pivot data, or setting up the plugin's DB migrator. Not for WordPress post meta or wp_options changes.
---

# WordPress database migrations (`ccwp_castandcrew_production`)

WordPress's `register_activation_hook()` **does not run when a plugin is updated** — it only runs on manual activation.
Because of that, every schema change needs a versioned upgrade path driven by `ccwp_db_version` in `wp_options`.

## How CurtainCallWP runs migrations

1. **Schema version constant:** Track the database schema version separately from `CCWP_PLUGIN_VERSION` (e.g.,
   `Migrator::DB_VERSION`) so normal code releases don't re-run schema work.
2. **Fresh installs (`Activator::run()`):** Runs the migrator to create the latest table schema and stores
   `ccwp_db_version`.
3. **Plugin updates (`plugins_loaded` hook):** Compares `get_option('ccwp_db_version', '0')` against
   `Migrator::DB_VERSION`. When the stored version is older, runs pending migration steps in order and updates
   `ccwp_db_version` only after they succeed.
4. **Concurrency guard:** Acquire a short-lived transient lock (`ccwp_db_migrating`, e.g., 60 seconds) before running
   upgrades so simultaneous page loads during an update don't run the same `ALTER TABLE` twice.

> **Current repo state:** `Activator::createPluginTables()` currently runs `dbDelta()` on activation and stores
> `ccwp_db_version = CCWP_PLUGIN_VERSION`, with no `plugins_loaded` upgrade runner yet. Before making your first live
> schema change, wire up `CurtainCall\LifeCycle\Migrator` (tracked in `docs/roadmap.md` Phase 4).

## What `dbDelta()` can — and cannot — do

WordPress's `dbDelta()` (`wp-admin/includes/upgrade.php`) diffs a `CREATE TABLE` statement against the live table.

| Operation | Use `dbDelta()`? | How to do it safely |
|---|---|---|
| Create a new table | Yes | `CREATE TABLE {$table} (...) {$charsetCollate};` |
| Add a new column | Yes | Add the column to the `CREATE TABLE` definition and run `dbDelta()` |
| Widen / change a column type | Usually | Test carefully; prefer explicit `ALTER TABLE` if data conversion is needed |
| Add an index / key | Yes | Add `KEY idx_name (col)` to `CREATE TABLE` |
| **Rename a column** | **No** | `dbDelta()` creates a second column instead. Run a versioned `ALTER TABLE ... CHANGE` (or `RENAME COLUMN`) |
| **Drop a column or index** | **No** | `dbDelta()` never drops columns/indexes. Run a versioned `ALTER TABLE ... DROP COLUMN` after checking it exists |
| **Add `PRIMARY KEY` / `UNIQUE` to existing dirty data** | **No (directly)** | Deduplicate/backfill rows in a versioned PHP step *before* adding the constraint |
| **Backfill / transform data** | **No** | Run a versioned PHP step (`$wpdb->query()` / `$wpdb->update()`) |

### `dbDelta()` formatting gotchas (critical)

`dbDelta()` parses SQL with regexes and silently fails if formatting is off:
- Use `CREATE TABLE {$table} (` — **not** `CREATE TABLE IF NOT EXISTS` (needed so `dbDelta()` can diff existing tables).
- Put **each column and key on its own line**.
- Put **two spaces** between `PRIMARY KEY` and `(col)`: `PRIMARY KEY  (id)`.
- Use **`KEY`**, never `INDEX`.
- Avoid backticks around column names inside the `dbDelta()` DDL string.
- Use uppercase SQL types/keywords (`BIGINT UNSIGNED NOT NULL`, `VARCHAR(191) DEFAULT NULL`).
- Do **not** duplicate `NULL` (e.g., avoid `DEFAULT NULL NULL`).

## Step-by-step: making a schema change

1. **Back up first** (in local dev, export from phpMyAdmin at `http://localhost:${PHP_MYADMIN_PORT:-8080}` or dump
   MariaDB).
2. **Update the canonical `CREATE TABLE` schema** so fresh installs immediately get the new structure cleanly.
3. **Add a versioned, idempotent migration step** for existing installs:
   - Bump `Migrator::DB_VERSION` (e.g., `'1.0.0'` → `'1.1.0'`).
   - Wrap the step in `if (version_compare($installedVersion, '1.1.0', '<')) { ... }`.
   - Make every `ALTER TABLE` **idempotent** by inspecting the live table first:
     ```php
     $hasColumn = (bool) $wpdb->get_var(
         $wpdb->prepare(
             'SHOW COLUMNS FROM `' . $table . '` LIKE %s',
             'new_column',
         ),
     );
     ```
     (Check indexes with `SHOW INDEX FROM \`{$table}\` WHERE Key_name = %s`.)
   - If transforming data, migrate data *before* dropping old columns or adding `NOT NULL` / `UNIQUE` constraints.
   - Update `ccwp_db_version` after each completed step so a failed later step never re-runs an earlier one.
4. **Update every PHP/JS sync partner**:
   - `plugin/CurtainCall/Models/CurtainCallPivot.php` (`$fields`, docblock properties)
   - `plugin/CurtainCall/Models/Traits/HasCastAndCrew.php` and `HasProductions.php`
   - `plugin/CurtainCall/Controllers/RelationsRestController.php`
   - `plugin/CurtainCall/Data/ProductionData.php` / `CastCrewData.php` (if serialized)
   - `resources/js/types/pivot.ts` and `resources/js/stores/relations-store.ts` (if exposed to JS)
   - `plugin/CurtainCall/LifeCycle/Uninstaller.php` (if any new table or option was added)
   - `docs/database.md` (document the updated schema)

## Verify both install paths (required)

Always test **both** scenarios locally in Docker (`http://wpsite.test`):

1. **Upgrade path (existing data):**
   - Seed realistic rows in `{prefix}ccwp_castandcrew_production` using the *old* schema.
   - Set `ccwp_db_version` back to the previous version in `wp_options`.
   - Load wp-admin (or trigger the migrator), then verify in phpMyAdmin:
     - `SHOW CREATE TABLE wp_ccwp_castandcrew_production` matches the expected schema.
     - Existing rows survived intact with expected values.
     - `ccwp_db_version` in `wp_options` updated to the new version.
   - Reload again and verify the migration does **not** re-run (no errors in `wp-content/debug.log`).
2. **Fresh install path:**
   - Drop the table and delete `ccwp_db_version` (or deactivate/re-activate on a clean DB).
   - Activate CurtainCallWP and verify `SHOW CREATE TABLE` matches the exact same schema as the upgraded table.
3. **Run code quality checks:**
   ```bash
   cd plugin && composer lint && composer analyze
   ```
