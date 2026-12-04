<?php

declare(strict_types=1);

namespace CurtainCall\Controllers;

use CurtainCall\Data\CastCrewData;
use CurtainCall\Data\ProductionData;
use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Models\Production;
use CurtainCall\Support\Query;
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
        $castCrewPostType = CastAndCrew::POST_TYPE;
        $where = [];
        $params = [];

        $productionId = $request->get_param('production_id');
        if (!$productionId) {
            return new WP_REST_Response([], 200);
        }

        $where[] = 'production_id = %d';
        $params[] = (int) $productionId;

        $type = $request->get_param('type');
        if ($type) {
            $where[] = 'type = %s';
            $params[] = $type;
        }

        // Get the pivot rows
        $pivotSql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where);
        $preparedSql = $wpdb->prepare($pivotSql, $params);
        /** @var list<array<string, mixed>> $pivotRows */
        $pivotRows = $preparedSql ? ($wpdb->get_results($preparedSql, ARRAY_A) ?: []) : [];
        /** @var Collection<int, CurtainCallPivot> $pivots */
        $pivots = collect($pivotRows)->map(static fn(array $row) => new CurtainCallPivot($row));

        // Then get the cast/crew members
        /** @var list<int> $memberIds */
        $memberIds = $pivots->pluck('cast_and_crew_id')->unique()->values()->toArray();
        /** @var Collection<int, WP_Post> $memberPosts */
        $memberPosts = collect();

        if (count($memberIds) > 0) {
            $placeholders = implode(',', array_fill(0, count($memberIds), '%d'));
            $postSql = $wpdb->prepare(
                Query::raw([
                    'SELECT *',
                    "FROM `{$wpdb->posts}`",
                    "WHERE `ID` IN ({$placeholders})",
                    'AND `post_type` = %s',
                ]),
                ...[...$memberIds, $castCrewPostType],
            );
            /** @var list<object> $postRows */
            $postRows = is_string($postSql) ? ($wpdb->get_results($postSql) ?: []) : [];
            /** @var Collection<int, WP_Post> $memberPosts */
            $memberPosts = collect($postRows)->map(static fn(object $row) => new WP_Post($row))->keyBy('ID');
        }

        // glue them together
        $castCrew = $pivots
            ->map(static function (CurtainCallPivot $pivot) use ($memberPosts) {
                $memberPost = $memberPosts->get($pivot->cast_and_crew_id);

                if (!$memberPost) {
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
        $productionPostType = Production::POST_TYPE;
        $where = [];
        $params = [];

        $castcrewId = $request->get_param('cast_and_crew_id');
        if (!$castcrewId) {
            return new WP_REST_Response([], 200);
        }

        $where[] = 'cast_and_crew_id = %d';
        $params[] = (int) $castcrewId;

        // Get the pivot rows
        $pivotSql = "SELECT * FROM {$table} WHERE " . implode(' AND ', $where);
        $preparedSql = $wpdb->prepare($pivotSql, $params);
        /** @var list<array<string, mixed>> $pivotRows */
        $pivotRows = $preparedSql ? ($wpdb->get_results($preparedSql, ARRAY_A) ?: []) : [];
        /** @var Collection<int, CurtainCallPivot> $pivots */
        $pivots = collect($pivotRows)->map(static fn(array $row) => new CurtainCallPivot($row));

        // Then get the productions
        /** @var list<int> $productionIds */
        $productionIds = $pivots->pluck('production_id')->unique()->values()->toArray();
        /** @var Collection<int, WP_Post> $productionPosts */
        $productionPosts = collect();

        if (count($productionIds) > 0) {
            $placeholders = implode(',', array_fill(0, count($productionIds), '%d'));
            $postSql = $wpdb->prepare(
                Query::raw([
                    'SELECT *',
                    "FROM `{$wpdb->posts}`",
                    "WHERE `ID` IN ({$placeholders})",
                    'AND `post_type` = %s',
                ]),
                ...[...$productionIds, $productionPostType],
            );
            /** @var list<object> $postRows */
            $postRows = is_string($postSql) ? ($wpdb->get_results($postSql) ?: []) : [];
            /** @var Collection<int, WP_Post> $productionPosts */
            $productionPosts = collect($postRows)->map(static fn(object $row) => new WP_Post($row))->keyBy('ID');
        }

        // glue them together
        $productions = $pivots
            ->map(static function (CurtainCallPivot $pivot) use ($productionPosts) {
                /** @var WP_Post|null $production */
                $productionPost = $productionPosts->get($pivot->production_id);

                if (!$productionPost) {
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
        $role = (string) ($request->get_param('role') ?? '');
        $order = $request->get_param('custom_order');

        if (!$productionId || !$castcrewId || !in_array($type, ['cast', 'crew'], true)) {
            return new WP_Error('ccwp_invalid_params', 'Invalid parameters', ['status' => 400]);
        }

        // Upsert semantics
        $data = [
            'production_id' => $productionId,
            'cast_and_crew_id' => $castcrewId,
            'type' => $type,
            'role' => sanitize_text_field($role),
            'custom_order' => is_null($order) ? null : (int) $order,
        ];

        // Check existing
        /** @var string $sql */
        $sql = $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE production_id=%d AND cast_and_crew_id=%d AND type=%s",
            $productionId,
            $castcrewId,
            $type,
        );
        $existing = $wpdb->get_var($sql);

        if ((int) $existing > 0) {
            $wpdb->update($table, $data, [
                'production_id' => $productionId,
                'cast_and_crew_id' => $castcrewId,
                'type' => $type,
            ]);
        } else {
            $wpdb->insert($table, $data);
        }

        return new WP_REST_Response(['ok' => true], 200);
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

        $wpdb->delete($table, $params);

        return new WP_REST_Response(['ok' => true], 200);
    }
}
