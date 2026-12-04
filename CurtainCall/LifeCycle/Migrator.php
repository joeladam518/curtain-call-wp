<?php

declare(strict_types=1);

namespace CurtainCall\LifeCycle;

use CurtainCall\Exceptions\WordpressDbInstanceNotFoundException;
use CurtainCall\Models\CurtainCallPivot;

final class Migrator
{
    public const DB_VERSION = '1.0.0';
    public const OPTION_KEY = 'ccwp_db_version';
    public const LOCK_TRANSIENT = 'ccwp_db_migrating';

    /**
     * Run pending database migrations automatically when the plugin updates.
     *
     * Hooked to `plugins_loaded` because WordPress does not fire
     * `register_activation_hook()` during plugin upgrades.
     *
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    public static function maybeUpgrade(): void
    {
        $installedVersion = self::getInstalledVersion();

        if (version_compare($installedVersion, self::DB_VERSION, '>=')) {
            return;
        }

        if (get_transient(self::LOCK_TRANSIENT) !== false) {
            return;
        }

        set_transient(self::LOCK_TRANSIENT, 1, 60);

        try {
            self::run();
        } finally {
            delete_transient(self::LOCK_TRANSIENT);
        }
    }

    /**
     * Create or upgrade the plugin's custom database tables to the latest schema version.
     *
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    public static function run(): void
    {
        self::createOrUpdateSchema();

        // Future versioned migration steps (for renames, drops, backfills, or keys that dbDelta() cannot handle)
        // belong here, guarded by version_compare(self::getInstalledVersion(), 'X.Y.Z', '<') and idempotency checks
        // via self::hasColumn() / self::hasIndex().

        update_option(self::OPTION_KEY, self::DB_VERSION, true);
    }

    /**
     * Return the currently stored database schema version, or '0' on fresh installs.
     *
     * @return string
     */
    public static function getInstalledVersion(): string
    {
        $value = get_option(self::OPTION_KEY, '0');

        return is_string($value) && $value !== '' ? $value : '0';
    }

    /**
     * Check whether a column exists on the pivot table (for idempotent ALTER TABLE migrations).
     *
     * @param string $column
     * @return bool
     * @throws WordpressDbInstanceNotFoundException
     */
    public static function hasColumn(string $column): bool
    {
        $wpdb = ccwp_get_wpdb();
        $table = CurtainCallPivot::getTableName();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema introspection helper for migrations.
        return $wpdb->get_var($wpdb->prepare('SHOW COLUMNS FROM %i LIKE %s', $table, $column)) !== null;
    }

    /**
     * Check whether an index/key exists on the pivot table (for idempotent index migrations).
     *
     * @param string $indexName
     * @return bool
     * @throws WordpressDbInstanceNotFoundException
     */
    public static function hasIndex(string $indexName): bool
    {
        $wpdb = ccwp_get_wpdb();
        $table = CurtainCallPivot::getTableName();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema introspection helper for migrations.
        return $wpdb->get_var($wpdb->prepare('SHOW INDEX FROM %i WHERE Key_name = %s', $table, $indexName)) !== null;
    }

    /**
     * Run dbDelta() against the canonical CREATE TABLE DDL for the pivot table.
     *
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    private static function createOrUpdateSchema(): void
    {
        $wpdb = ccwp_get_wpdb();
        $table = CurtainCallPivot::getTableName();
        $charsetCollate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            production_id BIGINT UNSIGNED NOT NULL,
            cast_and_crew_id BIGINT UNSIGNED NOT NULL,
            type VARCHAR(191) DEFAULT 'cast' NULL,
            role VARCHAR(191) DEFAULT NULL,
            custom_order SMALLINT UNSIGNED DEFAULT NULL
        ) {$charsetCollate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
