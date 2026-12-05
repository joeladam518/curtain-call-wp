<?php

declare(strict_types=1);

namespace CurtainCall\LifeCycle;

use CurtainCall\Controllers\SettingsController;
use CurtainCall\Exceptions\WordpressDbInstanceNotFoundException;
use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Models\Production;
use Override;

class Uninstaller implements LifeCycleHook
{
    /**
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    #[Override]
    public static function run(): void
    {
        $wpdb = ccwp_get_wpdb();

        static::deleteTable(CurtainCallPivot::getTableName());
        static::deletePosts(CastAndCrew::POST_TYPE);
        static::deletePosts(Production::POST_TYPE);
        static::deletePostMeta();
        static::deleteTaxonomy(Production::SEASONS_TAXONOMY);
        $wpdb->flush();

        delete_option(Migrator::OPTION_KEY);
        delete_transient(Migrator::LOCK_TRANSIENT);
        delete_option('ccwp_default_ticket_url');
        delete_option('ccwp_heading_productions');
        delete_option('ccwp_slug_productions');
        delete_option('ccwp_heading_cast_and_crew');
        delete_option('ccwp_slug_cast_and_crew');
        delete_option(SettingsController::FLUSH_REWRITE_OPTION);
        delete_option('ccwp_color_link_highlight');
        delete_option('ccwp_color_button_background');
        delete_option('ccwp_color_button_text');
        delete_option('ccwp_color_heading');
        delete_option('ccwp_color_text');
        delete_option('ccwp_color_text_muted');
        delete_option('ccwp_color_border');
        delete_option('ccwp_color_surface');
        delete_option('ccwp_color_surface_text');
        delete_option('ccwp_custom_css');
        flush_rewrite_rules(false);
    }

    /**
     * @param string $postType
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    protected static function deletePosts(string $postType): void
    {
        $wpdb = ccwp_get_wpdb();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin uninstall cleanup.
        $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE `post_type` = %s', $wpdb->posts, $postType));
    }

    /**
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    protected static function deletePostMeta(): void
    {
        $wpdb = ccwp_get_wpdb();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin uninstall cleanup.
        $wpdb->query($wpdb->prepare(
            'DELETE FROM %i WHERE `meta_key` LIKE %s OR `meta_key` LIKE %s',
            $wpdb->postmeta,
            '_ccwp_cast_crew_%',
            '_ccwp_production_%',
        ));
    }

    /**
     * @param string $table
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    protected static function deleteTable(string $table): void
    {
        $wpdb = ccwp_get_wpdb();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Dropping custom plugin pivot table on uninstall.
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
    }

    /**
     * @param string $taxonomy
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    protected static function deleteTaxonomy(string $taxonomy): void
    {
        $wpdb = ccwp_get_wpdb();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin uninstall taxonomy term cleanup.
        $wpdb->query($wpdb->prepare(
            'DELETE FROM %i WHERE `term_id` IN (
                SELECT `term_id` FROM (
                    SELECT t.`term_id`
                    FROM %i AS t
                    INNER JOIN %i AS tt ON tt.`term_id` = t.`term_id`
                    WHERE tt.`taxonomy` = %s
                ) AS matched_terms
            )',
            $wpdb->terms,
            $wpdb->terms,
            $wpdb->term_taxonomy,
            $taxonomy,
        ));

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin uninstall taxonomy cleanup.
        $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE `taxonomy` = %s', $wpdb->term_taxonomy, $taxonomy));
    }
}
