<?php

declare(strict_types=1);

namespace CurtainCall\LifeCycle;

use CurtainCall\Controllers\SettingsController;
use CurtainCall\Exceptions\WordpressDbInstanceNotFoundException;
use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Models\Production;
use CurtainCall\Support\Query;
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

        $sql = $wpdb->prepare('DELETE FROM %i WHERE `post_type` = %s;', $wpdb->posts, $postType);

        if (is_string($sql)) {
            $wpdb->query($sql);
        }
    }

    /**
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    protected static function deletePostMeta(): void
    {
        $wpdb = ccwp_get_wpdb();

        $sql = Query::raw([
            "DELETE FROM `{$wpdb->postmeta}`",
            "WHERE (`meta_key` LIKE '_ccwp_cast_crew_%' OR `meta_key` LIKE '_ccwp_production_%');",
        ]);

        $wpdb->query($sql);
    }

    /**
     * @param string $table
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    protected static function deleteTable(string $table): void
    {
        $wpdb = ccwp_get_wpdb();

        $sql = "DROP TABLE IF EXISTS `{$table}`;";

        $wpdb->query($sql);
    }

    /**
     * @param string $taxonomy
     * @return void
     * @throws WordpressDbInstanceNotFoundException
     */
    protected static function deleteTaxonomy(string $taxonomy): void
    {
        $wpdb = ccwp_get_wpdb();

        $termsSql = $wpdb->prepare(
            Query::raw("
                DELETE FROM `{$wpdb->terms}`
                WHERE `term_id` IN (
                    SELECT *
                    FROM (
                        SELECT `{$wpdb->terms}`.`term_id`
                        FROM `{$wpdb->terms}`
                        JOIN `{$wpdb->term_taxonomy}` ON `{$wpdb->term_taxonomy}`.`term_id` = `{$wpdb->terms}`.`term_id`
                        WHERE `{$wpdb->term_taxonomy}`.`taxonomy` = %s
                    ) as t
                );
            "),
            $taxonomy,
        );

        if (is_string($termsSql)) {
            $wpdb->query($termsSql);
        }

        $taxonomySql = $wpdb->prepare(
            'DELETE FROM %i WHERE `taxonomy` = %s;',
            $wpdb->term_taxonomy,
            $taxonomy,
        );

        if (is_string($taxonomySql)) {
            $wpdb->query($taxonomySql);
        }
    }
}
