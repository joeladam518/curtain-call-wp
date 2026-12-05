<?php

declare(strict_types=1);

namespace CurtainCall\Models\Traits;

use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Models\Production;
use Throwable;
use WP_Post;
use wpdb;

/**
 * @property-read int $ID
 */
trait HasProductions
{
    /**
     * @param string $type
     * @return list<int>
     * @throws Throwable
     * @global wpdb $wpdb
     */
    public function getProductionIds(string $type = 'both'): array
    {
        $wpdb = ccwp_get_wpdb();
        $pivotTable = CurtainCallPivot::getTableName();

        if ($type === 'cast' || $type === 'crew') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table query.
            $productions = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT `ccwp_join`.`production_id`, `ccwp_join`.`cast_and_crew_id`, `ccwp_join`.`type`
                     FROM %i AS `castcrew_posts`
                     INNER JOIN %i AS `ccwp_join` ON `castcrew_posts`.`ID` = `ccwp_join`.`cast_and_crew_id`
                     INNER JOIN %i AS `production_posts` ON `production_posts`.`ID` = `ccwp_join`.`production_id`
                     WHERE `castcrew_posts`.`ID` = %d AND `ccwp_join`.`type` = %s',
                    $wpdb->posts,
                    $pivotTable,
                    $wpdb->posts,
                    $this->ID,
                    $type,
                ),
                ARRAY_A,
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table query.
            $productions = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT `ccwp_join`.`production_id`, `ccwp_join`.`cast_and_crew_id`, `ccwp_join`.`type`
                     FROM %i AS `castcrew_posts`
                     INNER JOIN %i AS `ccwp_join` ON `castcrew_posts`.`ID` = `ccwp_join`.`cast_and_crew_id`
                     INNER JOIN %i AS `production_posts` ON `production_posts`.`ID` = `ccwp_join`.`production_id`
                     WHERE `castcrew_posts`.`ID` = %d AND (`ccwp_join`.`type` = %s OR `ccwp_join`.`type` = %s)',
                    $wpdb->posts,
                    $pivotTable,
                    $wpdb->posts,
                    $this->ID,
                    'cast',
                    'crew',
                ),
                ARRAY_A,
            );
        }

        /** @var list<array<string, mixed>> $productions */
        $productions = is_array($productions) ? $productions : [];

        if (count($productions) === 0) {
            return [];
        }

        /** @var list<int> $ids */
        $ids = [];
        foreach ($productions as $production) {
            $id = isset($production['production_id']) && is_numeric($production['production_id'])
                ? (int) $production['production_id']
                : 0;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<int, string>
     */
    public function getProductionNames(): array
    {
        /** @var list<WP_Post> $posts */
        $posts = get_posts([
            'post_type' => Production::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);

        /** @var array<int, string> $names */
        $names = [];
        foreach ($posts as $post) {
            $names[$post->ID] = $post->post_title;
        }

        return $names;
    }

    /**
     * @return array<int, Production>
     * @throws Throwable
     * @global wpdb $wpdb
     */
    public function getProductions(): array
    {
        $wpdb = ccwp_get_wpdb();
        $pivotTable = CurtainCallPivot::getTableName();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table join.
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT `production_posts`.*,
                    `ccwp_join`.`production_id` AS `ccwp_join_production_id`,
                    `ccwp_join`.`cast_and_crew_id` AS `ccwp_join_cast_and_crew_id`,
                    `ccwp_join`.`type` AS `ccwp_join_type`,
                    `ccwp_join`.`role` AS `ccwp_join_role`,
                    `ccwp_join`.`custom_order` AS `ccwp_join_custom_order`
                 FROM %i AS `castcrew_posts`
                 INNER JOIN %i AS `ccwp_join` ON `castcrew_posts`.`ID` = `ccwp_join`.`cast_and_crew_id`
                 INNER JOIN %i AS `production_posts` ON `production_posts`.`ID` = `ccwp_join`.`production_id`
                 WHERE `castcrew_posts`.`ID` = %d
                 ORDER BY `production_posts`.`post_title`',
                $wpdb->posts,
                $pivotTable,
                $wpdb->posts,
                $this->ID,
            ),
            ARRAY_A,
        );

        if (!is_array($rows) || $rows === []) {
            return [];
        }

        return collect($rows)
            ->map(static fn(array $row) => Production::fromArray($row))
            ->sort(static fn(Production $a, Production $b) => [$b->date_start, $a->name] <=> [$a->date_start, $b->name])
            ->values()
            ->all();
    }

    /**
     * @param string $type
     * @param list<array<string, mixed>> $productions
     * @return void
     * @throws Throwable
     */
    public function saveProductions(string $type, array $productions = []): void
    {
        $currentIds = $this->getProductionIds($type);

        /** @var array<int, array<string, mixed>> $normalizedProductions */
        $normalizedProductions = [];
        foreach ($productions as $production) {
            $rawId = $production['production_id'] ?? null;
            $productionId = is_numeric($rawId) ? (int) $rawId : 0;

            if ($productionId <= 0) {
                continue;
            }

            $normalizedProductions[$productionId] = $production;
        }

        /** @var list<int> $newIds */
        $newIds = array_keys($normalizedProductions);

        foreach ($normalizedProductions as $productionId => $production) {
            $role = isset($production['role']) && is_string($production['role'])
                ? sanitize_text_field($production['role'])
                : null;
            $order = isset($production['custom_order']) && is_numeric($production['custom_order'])
                ? (int) $production['custom_order']
                : null;

            if (in_array($productionId, $currentIds, true)) {
                $this->updateProduction($productionId, $type, $role, $order);
            } else {
                $this->insertProduction($productionId, $type, $role, $order);
            }
        }

        /** @var list<int> $toDeleteIds */
        $toDeleteIds = array_values(array_diff($currentIds, $newIds));

        foreach ($toDeleteIds as $productionId) {
            $this->deleteProduction($productionId, $type);
        }
    }

    /**
     * @param int $id
     * @param string $type
     * @param string|null $role
     * @param int|null $customOrder
     * @return void
     * @throws Throwable
     */
    protected function insertProduction(int $id, string $type, ?string $role, ?int $customOrder = null): void
    {
        $wpdb = ccwp_get_wpdb();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin pivot table insert.
        $wpdb->insert(
            CurtainCallPivot::getTableName(),
            [
                'production_id' => $id,
                'cast_and_crew_id' => $this->ID,
                'type' => $type,
                'role' => $role,
                'custom_order' => $customOrder,
            ],
            [
                '%d',
                '%d',
                '%s',
                '%s',
                '%d',
            ],
        );

        $wpdb->flush();
    }

    /**
     * @param int $id
     * @param string $type
     * @param string|null $role
     * @param int|null $customOrder
     * @return void
     * @throws Throwable
     */
    protected function updateProduction(int $id, string $type, ?string $role, ?int $customOrder = null): void
    {
        $wpdb = ccwp_get_wpdb();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table update.
        $wpdb->update(
            CurtainCallPivot::getTableName(),
            [
                'role' => $role,
                'custom_order' => $customOrder,
            ],
            [
                'production_id' => $id,
                'cast_and_crew_id' => $this->ID,
                'type' => $type,
            ],
            [
                '%s',
                '%d',
            ],
            [
                '%d',
                '%d',
                '%s',
            ],
        );

        $wpdb->flush();
    }

    /**
     * @param int $id
     * @param string $type
     * @return void
     * @throws Throwable
     */
    protected function deleteProduction(int $id, string $type): void
    {
        $wpdb = ccwp_get_wpdb();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table delete.
        $wpdb->delete(
            CurtainCallPivot::getTableName(),
            [
                'production_id' => $id,
                'cast_and_crew_id' => $this->ID,
                'type' => $type,
            ],
            [
                '%d',
                '%d',
                '%s',
            ],
        );

        $wpdb->flush();
    }
}
