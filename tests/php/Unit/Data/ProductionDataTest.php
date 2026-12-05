<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Data;

use Brain\Monkey\Functions;
use CurtainCall\Data\ProductionData;
use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Models\Production;
use CurtainCall\Tests\Unit\TestCase;
use WP_Post;

final class ProductionDataTest extends TestCase
{
    public function testFromProductionIncludesThumbnailAndEditUrl(): void
    {
        Functions\when('metadata_exists')->justReturn(false);
        Functions\when('get_post_meta')->justReturn([
            '_ccwp_production_name' => ['Macbeth'],
            '_ccwp_production_date_start' => ['2026-10-01'],
            '_ccwp_production_date_end' => ['2026-10-31'],
        ]);
        Functions\when('get_post_thumbnail_id')->justReturn(456);
        Functions\when('wp_get_attachment_image_src')->justReturn([
            'http://wpsite.test/wp-content/uploads/macbeth-150x150.jpg',
            150,
            150,
        ]);
        Functions\when('get_edit_post_link')->justReturn('http://wpsite.test/wp-admin/post.php?post=10&action=edit');

        $production = Production::make(new WP_Post([
            'ID' => 10,
            'post_type' => Production::POST_TYPE,
            'post_title' => 'Macbeth - 2026',
        ]))->setPivot(new CurtainCallPivot([
            'production_id' => 10,
            'cast_and_crew_id' => 55,
            'type' => 'crew',
            'role' => 'Director',
            'custom_order' => 1,
        ]));

        $dto = ProductionData::fromProduction($production);

        $this->assertSame([
            'ID' => 10,
            'name' => 'Macbeth',
            'dateStart' => '2026-10-01',
            'dateEnd' => '2026-10-31',
            'type' => 'crew',
            'role' => 'Director',
            'order' => 1,
            'thumbnailUrl' => 'http://wpsite.test/wp-content/uploads/macbeth-150x150.jpg',
            'editUrl' => 'http://wpsite.test/wp-admin/post.php?post=10&action=edit',
        ], $dto->toArray());
    }
}
