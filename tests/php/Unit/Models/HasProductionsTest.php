<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Models;

use Brain\Monkey\Functions;
use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Tests\Unit\TestCase;
use Mockery;
use WP_Post;
use wpdb;

final class HasProductionsTest extends TestCase
{
    public function testSaveProductionsUpdatesExistingStringIdsWithoutInsertingDuplicates(): void
    {
        Functions\when('get_post_meta')->justReturn([]);
        Functions\when('sanitize_text_field')->returnArg();

        $table = 'wp_' . CurtainCallPivot::TABLE_NAME;
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->posts = 'wp_posts';

        $wpdb->shouldReceive('prepare')->once()->andReturn('SQL');
        $wpdb->shouldReceive('get_results')->once()->andReturn([
            ['production_id' => 10, 'cast_and_crew_id' => 55, 'type' => 'cast'],
            ['production_id' => 11, 'cast_and_crew_id' => 55, 'type' => 'cast'],
        ]);

        // Existing production 10 (submitted as string '10') updates instead of duplicating
        $wpdb->shouldReceive('update')
            ->once()
            ->with(
                $table,
                ['role' => 'Macbeth', 'custom_order' => 0],
                ['production_id' => 10, 'cast_and_crew_id' => 55, 'type' => 'cast'],
                ['%s', '%d'],
                ['%d', '%d', '%s'],
            )
            ->andReturn(1);

        // New production 12 inserts
        $wpdb->shouldReceive('insert')
            ->once()
            ->with(
                $table,
                [
                    'production_id' => 12,
                    'cast_and_crew_id' => 55,
                    'type' => 'cast',
                    'role' => 'Puck',
                    'custom_order' => 3,
                ],
                ['%d', '%d', '%s', '%s', '%d'],
            )
            ->andReturn(1);

        // Removed production 11 deletes
        $wpdb->shouldReceive('delete')
            ->once()
            ->with(
                $table,
                ['production_id' => 11, 'cast_and_crew_id' => 55, 'type' => 'cast'],
                ['%d', '%d', '%s'],
            )
            ->andReturn(1);

        $wpdb->shouldReceive('flush')->times(3);
        $GLOBALS['wpdb'] = $wpdb;

        $person = CastAndCrew::make(new WP_Post([
            'ID' => 55,
            'post_type' => CastAndCrew::POST_TYPE,
            'post_title' => 'Jane Doe',
        ]));

        $person->saveProductions('cast', [
            ['production_id' => '10', 'role' => 'Macbeth', 'custom_order' => '0'],
            ['production_id' => '12', 'role' => 'Puck', 'custom_order' => '3'],
        ]);

        $this->addToAssertionCount(1);
    }
}
