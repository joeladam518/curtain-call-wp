<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Models;

use Brain\Monkey\Functions;
use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Models\Production;
use CurtainCall\Tests\Unit\TestCase;
use Mockery;
use WP_Post;
use wpdb;

final class HasCastAndCrewTest extends TestCase
{
    public function testSaveCastAndCrewUpdatesExistingStringIdsWithoutInsertingDuplicates(): void
    {
        Functions\when('get_post_meta')->justReturn([]);
        Functions\when('sanitize_text_field')->returnArg();

        $table = 'wp_' . CurtainCallPivot::TABLE_NAME;
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->posts = 'wp_posts';

        $wpdb->shouldReceive('prepare')->once()->andReturn('SQL');
        // MySQL returns numeric IDs as strings when fetched via ARRAY_A
        $wpdb->shouldReceive('get_results')->once()->andReturn([
            ['production_id' => '10', 'cast_and_crew_id' => '42', 'type' => 'cast'],
            ['production_id' => '10', 'cast_and_crew_id' => '99', 'type' => 'cast'],
        ]);

        // Existing member 42 (submitted as string '42' from $_POST) MUST update, not insert
        $wpdb->shouldReceive('update')
            ->once()
            ->with(
                $table,
                ['role' => 'Hamlet', 'custom_order' => 1],
                ['production_id' => 10, 'cast_and_crew_id' => 42, 'type' => 'cast'],
                ['%s', '%d'],
                ['%d', '%d', '%s'],
            )
            ->andReturn(1);

        // New member 77 MUST insert
        $wpdb->shouldReceive('insert')
            ->once()
            ->with(
                $table,
                [
                    'production_id' => 10,
                    'cast_and_crew_id' => 77,
                    'type' => 'cast',
                    'role' => 'Ophelia',
                    'custom_order' => 2,
                ],
                ['%d', '%d', '%s', '%s', '%d'],
            )
            ->andReturn(1);

        // Removed member 99 MUST delete
        $wpdb->shouldReceive('delete')
            ->once()
            ->with(
                $table,
                ['production_id' => 10, 'cast_and_crew_id' => 99, 'type' => 'cast'],
                ['%d', '%d', '%s'],
            )
            ->andReturn(1);

        $wpdb->shouldReceive('flush')->times(3);
        $GLOBALS['wpdb'] = $wpdb;

        $production = Production::make(new WP_Post([
            'ID' => 10,
            'post_type' => Production::POST_TYPE,
            'post_title' => 'Hamlet - 2026',
        ]));

        $production->saveCastAndCrew('cast', [
            ['cast_and_crew_id' => '42', 'role' => 'Hamlet', 'custom_order' => '1'],
            ['cast_and_crew_id' => '77', 'role' => 'Ophelia', 'custom_order' => '2'],
        ]);

        $this->addToAssertionCount(1);
    }

    public function testSaveCastAndCrewDeletesAllWhenEmptyListSubmitted(): void
    {
        Functions\when('get_post_meta')->justReturn([]);

        $table = 'wp_' . CurtainCallPivot::TABLE_NAME;
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->posts = 'wp_posts';

        $wpdb->shouldReceive('prepare')->once()->andReturn('SQL');
        $wpdb->shouldReceive('get_results')->once()->andReturn([
            ['production_id' => 10, 'cast_and_crew_id' => 42, 'type' => 'crew'],
        ]);
        $wpdb->shouldNotReceive('insert');
        $wpdb->shouldNotReceive('update');
        $wpdb->shouldReceive('delete')
            ->once()
            ->with(
                $table,
                ['production_id' => 10, 'cast_and_crew_id' => 42, 'type' => 'crew'],
                ['%d', '%d', '%s'],
            )
            ->andReturn(1);
        $wpdb->shouldReceive('flush')->once();
        $GLOBALS['wpdb'] = $wpdb;

        $production = Production::make(new WP_Post([
            'ID' => 10,
            'post_type' => Production::POST_TYPE,
        ]));

        $production->saveCastAndCrew('crew', []);

        $this->addToAssertionCount(1);
    }
}
