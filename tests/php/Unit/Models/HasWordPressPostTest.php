<?php

declare(strict_types=1);

namespace CurtainCall\Tests\Unit\Models;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use CurtainCall\Models\Production;
use CurtainCall\Tests\Unit\TestCase;
use WP_Post;

final class HasWordPressPostTest extends TestCase
{
    /**
     * Standard WordPress get_shortcode_regex() pattern for a given list of tags.
     */
    private static function shortcodeRegex(string $tagRegexp): string
    {
        return '\\[(\\[?)('
            . $tagRegexp
            . ')(?![\\w-])([^\\]\\/]*(?:\\/(?!\\])[^\\]\\/]*)*?)(?:(\\/)\\]|\\](?:([^\\[]*+(?:\\[(?!\\/\\2\\])[^\\[]*+)*+)\\[\\/\\2\\])?)(\\]?)';
    }

    public function testTheGalleryPreservesInlineStylesAndCachesGetPostGallery(): void
    {
        Functions\when('get_post_meta')->justReturn([]);

        $galleryHtml = "<style type='text/css'>#gallery-1 { margin: auto; }</style><div id='gallery-1' class='gallery'><figure class='gallery-item'></figure></div>";

        $wpPost = new WP_Post([
            'ID' => 10,
            'post_type' => Production::POST_TYPE,
        ]);

        Functions\expect('get_post_gallery')
            ->once()
            ->with($wpPost)
            ->andReturn($galleryHtml);

        $production = Production::make($wpPost);

        // Simulates single-ccwp_production.php checking getGallery() then echoing theGallery().
        $this->assertSame($galleryHtml, $production->getGallery());

        ob_start();
        $production->theGallery();
        $output = ob_get_clean();

        $this->assertSame($galleryHtml, $output);
    }

    public function testTheContentPreservesRenderedShortcodeAndEmbedHtml(): void
    {
        Functions\when('get_post_meta')->justReturn([]);

        $wpPost = new WP_Post([
            'ID' => 11,
            'post_type' => Production::POST_TYPE,
        ]);

        $rendered = '<p>Watch the trailer:</p><iframe src="https://example.com/embed"></iframe>';

        Functions\expect('get_the_content')
            ->once()
            ->with(null, false, $wpPost)
            ->andReturn('Watch the trailer:');

        Filters\expectApplied('the_content')
            ->once()
            ->with('Watch the trailer:')
            ->andReturn($rendered);

        $production = Production::make($wpPost);

        ob_start();
        $production->theContent();
        $output = ob_get_clean();

        $this->assertSame($rendered, $output);
    }

    public function testTheContentWithoutGalleryStripsGalleryShortcodesWithAttributes(): void
    {
        Functions\when('get_post_meta')->justReturn([]);

        $wpPost = new WP_Post([
            'ID' => 12,
            'post_type' => Production::POST_TYPE,
        ]);

        $rawContent = '<p>Opening night synopsis.</p>[gallery ids="101,102,103" columns="5"][gallery]<p>Literal [[gallery]] example.</p>';
        $expectedStripped = '<p>Opening night synopsis.</p><p>Literal [[gallery]] example.</p>';

        Functions\expect('get_the_content')
            ->once()
            ->with(null, false, $wpPost)
            ->andReturn($rawContent);

        Functions\expect('get_shortcode_regex')
            ->once()
            ->andReturn(self::shortcodeRegex('gallery|caption'));

        Functions\when('has_block')->justReturn(false);

        Filters\expectApplied('the_content')
            ->once()
            ->with($expectedStripped)
            ->andReturn($expectedStripped);

        $production = Production::make($wpPost);

        ob_start();
        $production->theContentWithoutGallery();
        $output = ob_get_clean();

        $this->assertSame($expectedStripped, $output);
    }

    public function testTheContentWithoutGalleryStripsFirstCoreGalleryBlock(): void
    {
        Functions\when('get_post_meta')->justReturn([]);

        $wpPost = new WP_Post([
            'ID' => 13,
            'post_type' => Production::POST_TYPE,
        ]);

        $rawContent = "<!-- wp:paragraph --><p>Show notes.</p><!-- /wp:paragraph -->\n<!-- wp:gallery --><figure></figure><!-- /wp:gallery -->";

        Functions\expect('get_the_content')
            ->once()
            ->with(null, false, $wpPost)
            ->andReturn($rawContent);

        Functions\expect('get_shortcode_regex')
            ->once()
            ->andReturn(self::shortcodeRegex('gallery'));

        Functions\expect('has_block')
            ->once()
            ->with('core/gallery', $rawContent)
            ->andReturn(true);

        $paragraphBlock = ['blockName' => 'core/paragraph', 'innerHTML' => '<p>Show notes.</p>'];
        $galleryBlock = ['blockName' => 'core/gallery', 'innerHTML' => '<figure></figure>'];

        Functions\expect('parse_blocks')
            ->once()
            ->with($rawContent)
            ->andReturn([$paragraphBlock, $galleryBlock]);

        Functions\expect('serialize_blocks')
            ->once()
            ->with([$paragraphBlock])
            ->andReturn('<p>Show notes.</p>');

        Filters\expectApplied('the_content')
            ->once()
            ->with('<p>Show notes.</p>')
            ->andReturn('<p>Show notes.</p>');

        $production = Production::make($wpPost);

        ob_start();
        $production->theContentWithoutGallery();
        $output = ob_get_clean();

        $this->assertSame('<p>Show notes.</p>', $output);
    }
}
