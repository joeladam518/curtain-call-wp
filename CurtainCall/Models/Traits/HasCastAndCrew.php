<?php

declare(strict_types=1);

namespace CurtainCall\Models\Traits;

use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\CurtainCallPivot;
use Illuminate\Support\Arr;
use Throwable;
use WP_Post;
use wpdb;

/**
 * @property-read int $ID
 */
trait HasCastAndCrew
{
    /**
     * @param string $type
     * @return array
     * @throws Throwable
     * @global wpdb $wpdb
     */
    public function getCastCrewIds(string $type = 'both'): array
    {
        $wpdb = ccwp_get_wpdb();
        $pivotTable = CurtainCallPivot::getTableName();

        if ($type === 'cast' || $type === 'crew') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table query.
            $castcrew = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT `ccwp_join`.`production_id`, `ccwp_join`.`cast_and_crew_id`, `ccwp_join`.`type`
                     FROM %i AS `production_posts`
                     INNER JOIN %i AS `ccwp_join` ON `production_posts`.`ID` = `ccwp_join`.`production_id`
                     INNER JOIN %i AS `castcrew_posts` ON `castcrew_posts`.`ID` = `ccwp_join`.`cast_and_crew_id`
                     WHERE `production_posts`.`ID` = %d AND `ccwp_join`.`type` = %s',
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
            $castcrew = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT `ccwp_join`.`production_id`, `ccwp_join`.`cast_and_crew_id`, `ccwp_join`.`type`
                     FROM %i AS `production_posts`
                     INNER JOIN %i AS `ccwp_join` ON `production_posts`.`ID` = `ccwp_join`.`production_id`
                     INNER JOIN %i AS `castcrew_posts` ON `castcrew_posts`.`ID` = `ccwp_join`.`cast_and_crew_id`
                     WHERE `production_posts`.`ID` = %d AND (`ccwp_join`.`type` = %s OR `ccwp_join`.`type` = %s)',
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

        /** @var list<array<string, mixed>> $castcrew */
        $castcrew = is_array($castcrew) ? $castcrew : [];

        if (count($castcrew) === 0) {
            return [];
        }

        $ids = Arr::map($castcrew, static fn(array $member) => $member['cast_and_crew_id'] ?? null);

        return array_unique(array_filter($ids));
    }

    /**
     * @return array<int, string>
     */
    public function getCastCrewNames(): array
    {
        /** @var list<WP_Post> $posts */
        $posts = get_posts([
            'post_type' => CastAndCrew::POST_TYPE,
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
     * @param string $type
     * @return array<int, CastAndCrew>
     * @throws Throwable
     */
    public function getCastAndCrew(string $type = 'both'): array
    {
        $wpdb = ccwp_get_wpdb();
        $pivotTable = CurtainCallPivot::getTableName();

        if ($type === 'cast' || $type === 'crew') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table join.
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT `castcrew_posts`.*,
                        `ccwp_join`.`production_id` AS `ccwp_join_production_id`,
                        `ccwp_join`.`cast_and_crew_id` AS `ccwp_join_cast_and_crew_id`,
                        `ccwp_join`.`type` AS `ccwp_join_type`,
                        `ccwp_join`.`role` AS `ccwp_join_role`,
                        `ccwp_join`.`custom_order` AS `ccwp_join_custom_order`
                     FROM %i AS `production_posts`
                     INNER JOIN %i AS `ccwp_join` ON `production_posts`.`ID` = `ccwp_join`.`production_id`
                     INNER JOIN %i AS `castcrew_posts` ON `castcrew_posts`.`ID` = `ccwp_join`.`cast_and_crew_id`
                     WHERE `production_posts`.`ID` = %d AND `ccwp_join`.`type` = %s
                     ORDER BY `ccwp_join`.`custom_order` DESC, `castcrew_posts`.`post_title` ASC',
                    $wpdb->posts,
                    $pivotTable,
                    $wpdb->posts,
                    $this->ID,
                    $type,
                ),
                ARRAY_A,
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table join.
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT `castcrew_posts`.*,
                        `ccwp_join`.`production_id` AS `ccwp_join_production_id`,
                        `ccwp_join`.`cast_and_crew_id` AS `ccwp_join_cast_and_crew_id`,
                        `ccwp_join`.`type` AS `ccwp_join_type`,
                        `ccwp_join`.`role` AS `ccwp_join_role`,
                        `ccwp_join`.`custom_order` AS `ccwp_join_custom_order`
                     FROM %i AS `production_posts`
                     INNER JOIN %i AS `ccwp_join` ON `production_posts`.`ID` = `ccwp_join`.`production_id`
                     INNER JOIN %i AS `castcrew_posts` ON `castcrew_posts`.`ID` = `ccwp_join`.`cast_and_crew_id`
                     WHERE `production_posts`.`ID` = %d AND (`ccwp_join`.`type` = %s OR `ccwp_join`.`type` = %s)
                     ORDER BY `ccwp_join`.`custom_order` DESC, `castcrew_posts`.`post_title` ASC',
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

        if (!is_array($rows) || $rows === []) {
            return [];
        }

        return collect($rows)
            ->map(static fn(array $row) => CastAndCrew::fromArray($row))
            ->sort(
                static fn(CastAndCrew $a, CastAndCrew $b) => (
                    [$a->getJoinOrder(), $a->name_last] <=> [$b->getJoinOrder(), $b->name_last]
                ),
            )
            ->values()
            ->all();
    }

    /**
     * @param string $type
     * @param list<array<string, mixed>> $castcrew
     * @return void
     * @throws Throwable
     */
    public function saveCastAndCrew(string $type, array $castcrew = []): void
    {
        $currentIds = $this->getCastCrewIds($type);

        /** @var list<int> $newIds */
        $newIds = [];
        if (!empty($castcrew)) {
            $newIds = Arr::map($castcrew, static fn(array $member) => $member['cast_and_crew_id'] ?? null);
            $newIds = array_filter($newIds);
        }

        // insert / update the production's castcrew
        if (count($newIds) > 0) {
            foreach ($castcrew as $member) {
                $castcrewId = is_numeric($member['cast_and_crew_id'])
                    ? (int) $member['cast_and_crew_id']
                    : null;

                if (!$castcrewId) {
                    continue;
                }

                $role = isset($member['role']) && is_string($member['role'])
                    ? sanitize_text_field($member['role'])
                    : null;
                $order = isset($member['custom_order']) && is_numeric($member['custom_order'])
                    ? (int) $member['custom_order']
                    : null;

                if (in_array($member['cast_and_crew_id'], $currentIds, true)) {
                    $this->updateCastCrew($castcrewId, $type, $role, $order);
                } else {
                    $this->insertCastCrew($castcrewId, $type, $role, $order);
                }
            }
        }

        // Determine the production's castcrew to be deleted
        /** @var list<int> $toDeleteIds */
        $toDeleteIds = [];
        if (!empty($currentIds)) {
            if (empty($newIds)) {
                $toDeleteIds = $currentIds;
            } else {
                $toDeleteIds = array_values(array_diff($currentIds, $newIds));
            }
        }

        if (count($toDeleteIds) > 0) {
            foreach ($toDeleteIds as $castcrewId) {
                $this->deleteCastCrew($castcrewId, $type);
            }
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
    protected function insertCastCrew(int $id, string $type, ?string $role, ?int $customOrder = null): void
    {
        $wpdb = ccwp_get_wpdb();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin pivot table insert.
        $wpdb->insert(
            CurtainCallPivot::getTableName(),
            [
                'production_id' => $this->ID,
                'cast_and_crew_id' => $id,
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
    protected function updateCastCrew(int $id, string $type, ?string $role, ?int $customOrder = null): void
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
                'production_id' => $this->ID,
                'cast_and_crew_id' => $id,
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
    protected function deleteCastCrew(int $id, string $type): void
    {
        $wpdb = ccwp_get_wpdb();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table delete.
        $wpdb->delete(
            CurtainCallPivot::getTableName(),
            [
                'production_id' => $this->ID,
                'cast_and_crew_id' => $id,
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
