<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Controllers;

use Brain\Monkey\Functions;
use CurtainCall\Controllers\RelationsRestController;
use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Tests\Unit\TestCase;
use Mockery;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use wpdb;

final class RelationsRestControllerTest extends TestCase
{
    public function testAttachReturnsBadRequestForInvalidParams(): void
    {
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $GLOBALS['wpdb'] = $wpdb;

        $response = RelationsRestController::attach(new WP_REST_Request([
            'production_id' => 0,
            'cast_and_crew_id' => 15,
            'type' => 'cast',
        ]));

        $this->assertInstanceOf(WP_Error::class, $response);
        $this->assertSame('ccwp_invalid_params', $response->get_error_code());
        $this->assertSame(['status' => 400], $response->get_error_data());
    }

    public function testAttachReturnsBadRequestForInvalidPreviousType(): void
    {
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $GLOBALS['wpdb'] = $wpdb;

        $response = RelationsRestController::attach(new WP_REST_Request([
            'production_id' => 10,
            'cast_and_crew_id' => 15,
            'type' => 'cast',
            'previous_type' => 'invalid',
        ]));

        $this->assertInstanceOf(WP_Error::class, $response);
        $this->assertSame('ccwp_invalid_params', $response->get_error_code());
    }

    public function testAttachInsertsWhenRelationDoesNotExist(): void
    {
        Functions\when('sanitize_text_field')->returnArg();

        $table = 'wp_' . CurtainCallPivot::TABLE_NAME;
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->shouldReceive('prepare')->once()->andReturn('SQL');
        $wpdb->shouldReceive('get_var')->once()->andReturn('0');
        $wpdb->shouldReceive('insert')
            ->once()
            ->with($table, [
                'production_id' => 10,
                'cast_and_crew_id' => 25,
                'type' => 'cast',
                'role' => 'Juliet',
                'custom_order' => 1,
            ])
            ->andReturn(1);
        $GLOBALS['wpdb'] = $wpdb;

        $response = RelationsRestController::attach(new WP_REST_Request([
            'production_id' => 10,
            'cast_and_crew_id' => 25,
            'type' => 'cast',
            'role' => 'Juliet',
            'custom_order' => 1,
        ]));

        $this->assertInstanceOf(WP_REST_Response::class, $response);
        $this->assertSame(200, $response->get_status());
        $this->assertSame(['ok' => true], $response->get_data());
    }

    public function testAttachMovesTypeAtomicallyWhenPreviousTypeProvided(): void
    {
        Functions\when('sanitize_text_field')->returnArg();

        $table = 'wp_' . CurtainCallPivot::TABLE_NAME;
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->shouldReceive('prepare')->twice()->andReturn('SQL_TARGET', 'SQL_PREVIOUS');
        // Target ('crew') does not exist yet; previous ('cast') does exist.
        $wpdb->shouldReceive('get_var')->with('SQL_TARGET')->once()->andReturn('0');
        $wpdb->shouldReceive('get_var')->with('SQL_PREVIOUS')->once()->andReturn('1');
        $wpdb->shouldReceive('update')
            ->once()
            ->with(
                $table,
                [
                    'production_id' => 10,
                    'cast_and_crew_id' => 25,
                    'type' => 'crew',
                    'role' => 'Stage Manager',
                    'custom_order' => 2,
                ],
                [
                    'production_id' => 10,
                    'cast_and_crew_id' => 25,
                    'type' => 'cast',
                ],
            )
            ->andReturn(1);
        $wpdb->shouldNotReceive('insert');
        $wpdb->shouldNotReceive('delete');
        $GLOBALS['wpdb'] = $wpdb;

        $response = RelationsRestController::attach(new WP_REST_Request([
            'production_id' => 10,
            'cast_and_crew_id' => 25,
            'type' => 'crew',
            'previous_type' => 'cast',
            'role' => 'Stage Manager',
            'custom_order' => 2,
        ]));

        $this->assertInstanceOf(WP_REST_Response::class, $response);
        $this->assertSame(['ok' => true], $response->get_data());
    }

    public function testAttachMergesAndDeletesPreviousRowWhenTargetTypeAlreadyExists(): void
    {
        Functions\when('sanitize_text_field')->returnArg();

        $table = 'wp_' . CurtainCallPivot::TABLE_NAME;
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->shouldReceive('prepare')->once()->andReturn('SQL_TARGET');
        $wpdb->shouldReceive('get_var')->with('SQL_TARGET')->once()->andReturn('1');
        $wpdb->shouldReceive('update')
            ->once()
            ->with(
                $table,
                [
                    'production_id' => 10,
                    'cast_and_crew_id' => 25,
                    'type' => 'crew',
                    'role' => 'Director',
                    'custom_order' => 0,
                ],
                [
                    'production_id' => 10,
                    'cast_and_crew_id' => 25,
                    'type' => 'crew',
                ],
            )
            ->andReturn(1);
        $wpdb->shouldReceive('delete')
            ->once()
            ->with($table, [
                'production_id' => 10,
                'cast_and_crew_id' => 25,
                'type' => 'cast',
            ])
            ->andReturn(1);
        $GLOBALS['wpdb'] = $wpdb;

        $response = RelationsRestController::attach(new WP_REST_Request([
            'production_id' => 10,
            'cast_and_crew_id' => 25,
            'type' => 'crew',
            'previous_type' => 'cast',
            'role' => 'Director',
            'custom_order' => 0,
        ]));

        $this->assertInstanceOf(WP_REST_Response::class, $response);
        $this->assertSame(['ok' => true], $response->get_data());
    }

    public function testDetachDeletesMatchingPivotRow(): void
    {
        $table = 'wp_' . CurtainCallPivot::TABLE_NAME;
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->shouldReceive('delete')
            ->once()
            ->with($table, [
                'production_id' => 10,
                'cast_and_crew_id' => 25,
                'type' => 'cast',
            ])
            ->andReturn(1);
        $GLOBALS['wpdb'] = $wpdb;

        $response = RelationsRestController::detach(new WP_REST_Request([
            'production_id' => 10,
            'cast_and_crew_id' => 25,
            'type' => 'cast',
        ]));

        $this->assertInstanceOf(WP_REST_Response::class, $response);
        $this->assertSame(['ok' => true], $response->get_data());
    }

    public function testDetachReturnsBadRequestForInvalidType(): void
    {
        $wpdb = Mockery::mock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $GLOBALS['wpdb'] = $wpdb;

        $response = RelationsRestController::detach(new WP_REST_Request([
            'production_id' => 10,
            'cast_and_crew_id' => 25,
            'type' => 'bogus',
        ]));

        $this->assertInstanceOf(WP_Error::class, $response);
        $this->assertSame('ccwp_invalid_params', $response->get_error_code());
    }
}
