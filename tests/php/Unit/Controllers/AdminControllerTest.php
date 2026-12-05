<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Controllers;

use Brain\Monkey\Functions;
use CurtainCall\Controllers\AdminController;
use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\Production;
use CurtainCall\Tests\Unit\TestCase;
use WP_Screen;

final class AdminControllerTest extends TestCase
{
    public function testSetTitleOnPostSaveReturnsEarlyWhenNotEditPost(): void
    {
        $controller = new AdminController();
        $data = ['post_title' => 'Original', 'post_name' => 'original'];

        $result = $controller->setTitleOnPostSave($data, ['post_type' => Production::POST_TYPE]);

        $this->assertSame($data, $result);
    }

    public function testSetTitleOnPostSaveIgnoresNonCurtainCallPosts(): void
    {
        $controller = new AdminController();
        $data = ['post_title' => 'Blog Post', 'post_name' => 'blog-post'];

        $result = $controller->setTitleOnPostSave($data, [
            'action' => 'editpost',
            'post_type' => 'post',
        ]);

        $this->assertSame($data, $result);
    }

    public function testSetTitleOnPostSaveFormatsProductionTitleWithYear(): void
    {
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_title')->alias(static fn(string $title): string => strtolower(
            (string) preg_replace('/[^a-zA-Z0-9]+/', '-', trim($title)),
        ));

        $controller = new AdminController();
        $result = $controller->setTitleOnPostSave(
            ['post_title' => '', 'post_name' => ''],
            [
                'ID' => 42,
                'action' => 'editpost',
                'post_type' => Production::POST_TYPE,
                'ccwp_production_name' => 'Little Shop of Horrors',
                'ccwp_date_start' => '2026-10-15',
            ],
        );

        $this->assertSame('Little Shop of Horrors - 2026', $result['post_title']);
        $this->assertSame('little-shop-of-horrors-2026', $result['post_name']);
    }

    public function testSetTitleOnPostSaveFormatsCastCrewFullName(): void
    {
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_title')->alias(static fn(string $title): string => strtolower(
            (string) preg_replace('/[^a-zA-Z0-9]+/', '-', trim($title)),
        ));

        $controller = new AdminController();
        $result = $controller->setTitleOnPostSave(
            ['post_title' => '', 'post_name' => ''],
            [
                'ID' => 7,
                'action' => 'editpost',
                'post_type' => CastAndCrew::POST_TYPE,
                'ccwp_name_first' => '  Jane ',
                'ccwp_name_last' => ' Doe ',
            ],
        );

        $this->assertSame('Jane Doe', $result['post_title']);
        $this->assertSame('jane-doe', $result['post_name']);
    }

    public function testEnqueueStylesSkipsNonCurtainCallScreens(): void
    {
        $screen = new WP_Screen();
        $screen->id = 'edit-post';
        $screen->post_type = 'post';

        Functions\when('get_current_screen')->justReturn($screen);
        Functions\expect('wp_enqueue_style')->never();

        $controller = new AdminController();
        $controller->enqueueStyles();

        $this->addToAssertionCount(1);
    }

    public function testEnqueueStylesIncludesWpComponentsDependencyOnCurtainCallScreen(): void
    {
        $screen = new WP_Screen();
        $screen->id = Production::POST_TYPE;
        $screen->base = 'post';
        $screen->post_type = Production::POST_TYPE;

        Functions\when('get_current_screen')->justReturn($screen);
        Functions\when('plugin_dir_url')->justReturn('http://wpsite.test/wp-content/plugins/CurtainCallWP/');
        Functions\when('plugin_dir_path')->justReturn(CCWP_PLUGIN_PATH);
        Functions\expect('wp_enqueue_style')
            ->once()
            ->with(
                CCWP_PLUGIN_NAME . '_admin_metaboxes',
                'http://wpsite.test/wp-content/plugins/CurtainCallWP/assets/admin/curtain-call-admin.css',
                ['wp-components'],
                \Mockery::type('string'),
            );
        Functions\expect('wp_style_add_data')->once();

        $controller = new AdminController();
        $controller->enqueueStyles();

        $this->addToAssertionCount(1);
    }

    public function testEnqueueScriptsSkipsBlockEditorScreen(): void
    {
        $screen = new WP_Screen();
        $screen->base = 'post';
        $screen->post_type = Production::POST_TYPE;
        $screen->is_block_editor = true;

        Functions\when('get_current_screen')->justReturn($screen);
        Functions\expect('wp_enqueue_script')->never();

        $controller = new AdminController();
        $controller->enqueueScripts();

        $this->addToAssertionCount(1);
    }
}
