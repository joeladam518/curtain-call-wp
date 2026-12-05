<?php

declare(strict_types=1);

namespace CurtainCall\Controllers;

use CurtainCall\Data\CastCrewData;
use CurtainCall\Data\ProductionData;
use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Models\Production;
use Illuminate\Support\Collection;
use Throwable;
use WP_Error;
use WP_Post;
use WP_REST_Request;
use WP_REST_Response;

final class RelationsRestController extends RestController
{
    public static function registerRoutes(): void
    {
        register_rest_route(self::REST_NAMESPACE, '/relations', [
            [
                'methods' => 'POST',
                'callback' => [self::class, 'attach'],
                'permission_callback' => static fn() => current_user_can('edit_posts'),
                'args' => [
                    'cast_and_crew_id' => ['type' => 'integer', 'required' => true],
                    'production_id' => ['type' => 'integer', 'required' => true],
                    'type' => ['type' => 'string', 'required' => true, 'enum' => ['cast', 'crew']],
                    'previous_type' => ['type' => 'string', 'required' => false, 'enum' => ['cast', 'crew']],
                    'role' => ['type' => 'string', 'required' => false],
                    'custom_order' => ['type' => 'integer', 'required' => false],
                ],
            ],
            [
                'methods' => 'DELETE',
                'callback' => [self::class, 'detach'],
                'permission_callback' => static fn() => current_user_can('edit_posts'),
                'args' => [
                    'production_id' => ['type' => 'integer', 'required' => true],
                    'cast_and_crew_id' => ['type' => 'integer', 'required' => true],
                    'type' => ['type' => 'string', 'required' => false, 'enum' => ['cast', 'crew']],
                ],
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/relations/cast-crew', [
            [
                'methods' => 'GET',
                'callback' => [self::class, 'getCastCrew'],
                'permission_callback' => static fn() => current_user_can('edit_posts'),
                'args' => [
                    'production_id' => ['type' => 'integer', 'required' => false],
                    'type' => ['type' => 'string', 'required' => false, 'enum' => ['cast', 'crew']],
                ],
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/relations/productions', [
            [
                'methods' => 'GET',
                'callback' => [self::class, 'getProductions'],
                'permission_callback' => static fn() => current_user_can('edit_posts'),
                'args' => [
                    'cast_and_crew_id' => ['type' => 'integer', 'required' => false],
                ],
            ],
        ]);
    }

    /**
     * @throws Throwable
     */
    public static function getCastCrew(WP_REST_Request $request): WP_REST_Response
    {
        $wpdb = ccwp_get_wpdb();
        $table = $wpdb->prefix . CurtainCallPivot::TABLE_NAME;
        $productionId = (int) $request->get_param('production_id');

        if ($productionId <= 0) {
            return new WP_REST_Response([], 200);
        }

        $type = $request->get_param('type');

        if (is_string($type) && $type !== '') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table read.
            $pivotRows = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT * FROM %i WHERE `production_id` = %d AND `type` = %s',
                    $table,
                    $productionId,
                    $type,
                ),
                ARRAY_A,
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table read.
            $pivotRows = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT * FROM %i WHERE `production_id` = %d',
                    $table,
                    $productionId,
                ),
                ARRAY_A,
            );
        }

        /** @var list<array<string, mixed>> $pivotRows */
        $pivotRows = is_array($pivotRows) ? $pivotRows : [];
        /** @var Collection<int, CurtainCallPivot> $pivots */
        $pivots = collect($pivotRows)->map(static fn(array $row) => new CurtainCallPivot($row));

        /** @var list<int> $memberIds */
        $memberIds = $pivots->pluck('cast_and_crew_id')->unique()->values()->toArray();
        /** @var Collection<int, WP_Post> $memberPosts */
        $memberPosts = collect();

        if (count($memberIds) > 0) {
            /** @var list<WP_Post> $posts */
            $posts = get_posts([
                'post_type' => CastAndCrew::POST_TYPE,
                'post__in' => $memberIds,
                'posts_per_page' => count($memberIds),
                'post_status' => 'any',
                'orderby' => 'none',
            ]);
            /** @var Collection<int, WP_Post> $memberPosts */
            $memberPosts = collect($posts)->keyBy('ID');
        }

        $castCrew = $pivots
            ->map(static function (CurtainCallPivot $pivot) use ($memberPosts) {
                $memberPost = $memberPosts->get($pivot->cast_and_crew_id);

                if (!$memberPost instanceof WP_Post) {
                    return null;
                }

                $member = CastAndCrew::make($memberPost)->setPivot($pivot);

                return CastCrewData::fromCastCrew($member);
            })
            ->filter()
            ->sort(
                static fn(CastCrewData $a, CastCrewData $b) => [$a->order, $a->lastName] <=> [$b->order, $b->lastName],
            )
            ->values()
            ->toArray();

        return new WP_REST_Response($castCrew, 200);
    }

    /**
     * @throws Throwable
     */
    public static function getProductions(WP_REST_Request $request): WP_REST_Response
    {
        $wpdb = ccwp_get_wpdb();
        $table = $wpdb->prefix . CurtainCallPivot::TABLE_NAME;
        $castcrewId = (int) $request->get_param('cast_and_crew_id');

        if ($castcrewId <= 0) {
            return new WP_REST_Response([], 200);
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table read.
        $pivotRows = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE `cast_and_crew_id` = %d',
                $table,
                $castcrewId,
            ),
            ARRAY_A,
        );

        /** @var list<array<string, mixed>> $pivotRows */
        $pivotRows = is_array($pivotRows) ? $pivotRows : [];
        /** @var Collection<int, CurtainCallPivot> $pivots */
        $pivots = collect($pivotRows)->map(static fn(array $row) => new CurtainCallPivot($row));

        /** @var list<int> $productionIds */
        $productionIds = $pivots->pluck('production_id')->unique()->values()->toArray();
        /** @var Collection<int, WP_Post> $productionPosts */
        $productionPosts = collect();

        if (count($productionIds) > 0) {
            /** @var list<WP_Post> $posts */
            $posts = get_posts([
                'post_type' => Production::POST_TYPE,
                'post__in' => $productionIds,
                'posts_per_page' => count($productionIds),
                'post_status' => 'any',
                'orderby' => 'none',
            ]);
            /** @var Collection<int, WP_Post> $productionPosts */
            $productionPosts = collect($posts)->keyBy('ID');
        }

        $productions = $pivots
            ->map(static function (CurtainCallPivot $pivot) use ($productionPosts) {
                $productionPost = $productionPosts->get($pivot->production_id);

                if (!$productionPost instanceof WP_Post) {
                    return null;
                }

                $production = Production::make($productionPost)->setPivot($pivot);

                return ProductionData::fromProduction($production);
            })
            ->filter()
            ->sort(
                static fn(ProductionData $a, ProductionData $b) => (
                    [$b->dateStart, $a->name] <=> [$a->dateStart, $b->name]
                ),
            )
            ->values()
            ->toArray();

        return new WP_REST_Response($productions, 200);
    }

    /**
     * @throws Throwable
     */
    public static function attach(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $wpdb = ccwp_get_wpdb();
        $table = $wpdb->prefix . CurtainCallPivot::TABLE_NAME;
        $productionId = (int) $request->get_param('production_id');
        $castcrewId = (int) $request->get_param('cast_and_crew_id');
        $type = (string) $request->get_param('type');
        $previousTypeParam = $request->get_param('previous_type');
        $previousType = is_string($previousTypeParam) && $previousTypeParam !== '' ? $previousTypeParam : null;
        $role = (string) ($request->get_param('role') ?? '');
        $order = $request->get_param('custom_order');

        if ($productionId <= 0 || $castcrewId <= 0 || !in_array($type, ['cast', 'crew'], true)) {
            return new WP_Error('ccwp_invalid_params', 'Invalid parameters', ['status' => 400]);
        }

        if ($previousType !== null && !in_array($previousType, ['cast', 'crew'], true)) {
            return new WP_Error('ccwp_invalid_params', 'Invalid parameters', ['status' => 400]);
        }

        $data = [
            'production_id' => $productionId,
            'cast_and_crew_id' => $castcrewId,
            'type' => $type,
            'role' => sanitize_text_field($role),
            'custom_order' => is_null($order) || $order === '' ? null : (int) $order,
        ];

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table upsert check.
        $existingTarget = (int) $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM %i WHERE `production_id` = %d AND `cast_and_crew_id` = %d AND `type` = %s',
                $table,
                $productionId,
                $castcrewId,
                $type,
            ),
        );

        if ($previousType !== null && $previousType !== $type) {
            self::switchRelationType(
                $wpdb,
                $table,
                $data,
                $productionId,
                $castcrewId,
                $type,
                $previousType,
                $existingTarget,
            );

            return new WP_REST_Response(['ok' => true], 200);
        }

        if ($existingTarget > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table update.
            $wpdb->update($table, $data, [
                'production_id' => $productionId,
                'cast_and_crew_id' => $castcrewId,
                'type' => $type,
            ]);
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin pivot table insert.
            $wpdb->insert($table, $data);
        }

        return new WP_REST_Response(['ok' => true], 200);
    }

    /**
     * Move an existing relation from one type (cast/crew) to the other without leaving duplicates.
     *
     * @param \wpdb $wpdb
     * @param string $table
     * @param array<string, int|string|null> $data
     * @param int $productionId
     * @param int $castcrewId
     * @param string $type
     * @param string $previousType
     * @param int $existingTarget
     * @return void
     */
    private static function switchRelationType(
        \wpdb $wpdb,
        string $table,
        array $data,
        int $productionId,
        int $castcrewId,
        string $type,
        string $previousType,
        int $existingTarget,
    ): void {
        if ($existingTarget > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table update.
            $wpdb->update($table, $data, [
                'production_id' => $productionId,
                'cast_and_crew_id' => $castcrewId,
                'type' => $type,
            ]);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table delete.
            $wpdb->delete($table, [
                'production_id' => $productionId,
                'cast_and_crew_id' => $castcrewId,
                'type' => $previousType,
            ]);

            return;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table check for previous type row.
        $existingPrevious = (int) $wpdb->get_var(
            $wpdb->prepare(
                'SELECT COUNT(*) FROM %i WHERE `production_id` = %d AND `cast_and_crew_id` = %d AND `type` = %s',
                $table,
                $productionId,
                $castcrewId,
                $previousType,
            ),
        );

        if ($existingPrevious > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table type update.
            $wpdb->update($table, $data, [
                'production_id' => $productionId,
                'cast_and_crew_id' => $castcrewId,
                'type' => $previousType,
            ]);

            return;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin pivot table insert.
        $wpdb->insert($table, $data);
    }

    /**
     * @throws Throwable
     */
    public static function detach(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $wpdb = ccwp_get_wpdb();
        $table = $wpdb->prefix . CurtainCallPivot::TABLE_NAME;
        $productionId = (int) $request->get_param('production_id');
        $castcrewId = (int) $request->get_param('cast_and_crew_id');

        if (!$productionId || !$castcrewId) {
            return new WP_Error('ccwp_invalid_params', 'Invalid parameters', ['status' => 400]);
        }

        $params = ['production_id' => $productionId, 'cast_and_crew_id' => $castcrewId];

        if ($request->has_param('type')) {
            $type = (string) $request->get_param('type');

            if (!in_array($type, ['cast', 'crew'], true)) {
                return new WP_Error('ccwp_invalid_params', 'Invalid parameters', ['status' => 400]);
            }

            $params['type'] = $type;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin pivot table delete.
        $wpdb->delete($table, $params);

        return new WP_REST_Response(['ok' => true], 200);
    }
}
