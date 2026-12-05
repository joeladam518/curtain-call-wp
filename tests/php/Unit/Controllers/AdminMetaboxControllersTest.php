<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Controllers;

use Brain\Monkey\Functions;
use CurtainCall\Controllers\AdminCastCrewMetaboxController;
use CurtainCall\Controllers\AdminProductionMetaboxController;
use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\Production;
use CurtainCall\Tests\Unit\TestCase;
use WP_Screen;

final class AdminMetaboxControllersTest extends TestCase
{
    public function testProductionMetaboxesAreHiddenInBlockEditor(): void
    {
        $screen = new WP_Screen();
        $screen->post_type = Production::POST_TYPE;
        $screen->is_block_editor = true;

        Functions\when('get_current_screen')->justReturn($screen);
        Functions\expect('add_meta_box')->never();

        $controller = new AdminProductionMetaboxController();
        $controller->addMetaboxes();

        $this->addToAssertionCount(1);
    }

    public function testProductionMetaboxesRegisterDetailsAfterTitleInClassicEditor(): void
    {
        $screen = new WP_Screen();
        $screen->post_type = Production::POST_TYPE;
        $screen->is_block_editor = false;

        Functions\when('get_current_screen')->justReturn($screen);
        Functions\when('__')->returnArg();

        $controller = new AdminProductionMetaboxController();

        Functions\expect('add_meta_box')
            ->once()
            ->with(
                'ccwp_production_details',
                'Production Details',
                [$controller, 'renderDetailsMetabox'],
                Production::POST_TYPE,
                'ccwp_after_title',
                'high',
            );

        Functions\expect('add_meta_box')
            ->once()
            ->with(
                'ccwp_add_cast_and_crew_to_production',
                'Cast & Crew',
                [$controller, 'renderAddCastCrewMetabox'],
                Production::POST_TYPE,
                'normal',
                'high',
            );

        $controller->addMetaboxes();

        $this->addToAssertionCount(1);
    }

    public function testCastCrewMetaboxesAreHiddenInBlockEditor(): void
    {
        $screen = new WP_Screen();
        $screen->post_type = CastAndCrew::POST_TYPE;
        $screen->is_block_editor = true;

        Functions\when('get_current_screen')->justReturn($screen);
        Functions\expect('add_meta_box')->never();

        $controller = new AdminCastCrewMetaboxController();
        $controller->addMetaboxes();

        $this->addToAssertionCount(1);
    }

    public function testCastCrewMetaboxesRegisterDetailsAfterTitleInClassicEditor(): void
    {
        $screen = new WP_Screen();
        $screen->post_type = CastAndCrew::POST_TYPE;
        $screen->is_block_editor = false;

        Functions\when('get_current_screen')->justReturn($screen);
        Functions\when('__')->returnArg();

        $controller = new AdminCastCrewMetaboxController();

        Functions\expect('add_meta_box')
            ->once()
            ->with(
                'ccwp_cast_and_cast_details',
                'Cast & Crew Details',
                [$controller, 'renderDetailsMetabox'],
                CastAndCrew::POST_TYPE,
                'ccwp_after_title',
                'high',
            );

        Functions\expect('add_meta_box')
            ->once()
            ->with(
                'ccwp_add_productions_to_cast_crew',
                'Productions',
                [$controller, 'renderAddProductionsMetabox'],
                CastAndCrew::POST_TYPE,
                'normal',
                'high',
            );

        $controller->addMetaboxes();

        $this->addToAssertionCount(1);
    }
}
