<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Data;

use Brain\Monkey\Functions;
use CurtainCall\Data\CastCrewData;
use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\CurtainCallPivot;
use CurtainCall\Tests\Unit\TestCase;
use WP_Post;

final class CastCrewDataTest extends TestCase
{
    public function testFromCastCrewIncludesThumbnailAndEditUrl(): void
    {
        Functions\when('metadata_exists')->justReturn(false);
        Functions\when('get_post_meta')->justReturn([
            '_ccwp_cast_crew_name_first' => ['Jane'],
            '_ccwp_cast_crew_name_last' => ['Doe'],
        ]);
        Functions\when('get_post_thumbnail_id')->justReturn(123);
        Functions\when('wp_get_attachment_image_src')->justReturn([
            'http://wpsite.test/wp-content/uploads/jane-150x150.jpg',
            150,
            150,
        ]);
        Functions\when('get_edit_post_link')->justReturn('http://wpsite.test/wp-admin/post.php?post=55&action=edit');

        $person = CastAndCrew::make(new WP_Post([
            'ID' => 55,
            'post_type' => CastAndCrew::POST_TYPE,
            'post_title' => 'Jane Doe',
        ]))->setPivot(new CurtainCallPivot([
            'production_id' => 10,
            'cast_and_crew_id' => 55,
            'type' => 'cast',
            'role' => 'Lady Macbeth',
            'custom_order' => 2,
        ]));

        $dto = CastCrewData::fromCastCrew($person);

        $this->assertSame([
            'ID' => 55,
            'nameFirst' => 'Jane',
            'nameLast' => 'Doe',
            'fullName' => 'Jane Doe',
            'role' => 'Lady Macbeth',
            'type' => 'cast',
            'order' => 2,
            'thumbnailUrl' => 'http://wpsite.test/wp-content/uploads/jane-150x150.jpg',
            'editUrl' => 'http://wpsite.test/wp-admin/post.php?post=55&action=edit',
        ], $dto->toArray());
    }
}
