<?php

declare(strict_types=1);

namespace CurtainCall\Controllers;

use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\Production;
use CurtainCall\Support\Asset;
use CurtainCall\Support\View;
use Illuminate\Support\Arr;
use WP_Post;

final class FrontendController
{
    /**
     * Register the stylesheets for the public-facing side of the site
     *
     * @return void
     */
    public function enqueueStyles(): void
    {
        $fontawesomeSrc = ccwp_plugin_url('assets/frontend/fontawesomefree.css');
        $fontawesomeAsset = Asset::manifest('frontend/fontawesomefree');
        $frontendSrc = ccwp_plugin_url('assets/frontend/curtain-call-wp-frontend.css');
        $frontendAsset = Asset::manifest('frontend/curtain-call-wp-frontend');

        wp_enqueue_style('fontawesomefree', $fontawesomeSrc, [], $fontawesomeAsset['version']);
        wp_style_add_data('fontawesomefree', 'rtl', 'replace');
        wp_enqueue_style(CCWP_PLUGIN_NAME, $frontendSrc, [], $frontendAsset['version']);
        wp_style_add_data(CCWP_PLUGIN_NAME, 'rtl', 'replace');
        Asset::enqueueStyleHmr(CCWP_PLUGIN_NAME, 'frontend/curtain-call-wp-frontend');

        $customColorCss = $this->generateCustomColorCss();
        if ($customColorCss !== '') {
            wp_add_inline_style(CCWP_PLUGIN_NAME, $customColorCss);
        }

        $customCss = $this->getCustomCss();
        if ($customCss !== '') {
            wp_add_inline_style(CCWP_PLUGIN_NAME, $customCss);
        }
    }

    /**
     * Generate inline `:root` CSS custom properties from saved color settings.
     *
     * @return string
     */
    private function generateCustomColorCss(): string
    {
        /** @var list<string> $cssVars */
        $cssVars = [];

        foreach (SettingsController::COLOR_OPTIONS as $optionKey => $cssProperty) {
            $rawColor = get_option($optionKey, '');

            if (!is_string($rawColor) || $rawColor === '') {
                continue;
            }

            $sanitizedColor = sanitize_hex_color($rawColor);

            if (is_string($sanitizedColor) && $sanitizedColor !== '') {
                $cssVars[] = "{$cssProperty}: {$sanitizedColor}";
            }
        }

        if ($cssVars === []) {
            return '';
        }

        return ':root { ' . implode('; ', $cssVars) . '; }';
    }

    /**
     * Retrieve and sanitize user-defined Custom CSS from plugin settings.
     *
     * @return string
     */
    private function getCustomCss(): string
    {
        $rawCss = get_option('ccwp_custom_css', '');

        return SettingsController::sanitizeCustomCss($rawCss);
    }

    /**
     * Determine if the current theme (classic or block) provides a CPT-specific template.
     *
     * @param string $type
     * @param array<int|string, string> $templates
     * @return bool
     */
    private function themeHasTemplate(string $type, array $templates): bool
    {
        /** @var list<string> $specificTemplates */
        $specificTemplates = array_values(Arr::where(
            $templates,
            static fn(string $item): bool => $item !== "{$type}.php",
        ));

        if ($specificTemplates === []) {
            return false;
        }

        $themeTemplate = locate_template($specificTemplates, false, false, []);

        if ($themeTemplate !== '') {
            return true;
        }

        if (function_exists('wp_is_block_theme') && wp_is_block_theme() && function_exists('get_block_templates')) {
            $blockSlugs = array_map(
                static fn(string $file): string => preg_replace('/\.php$/', '', $file) ?? $file,
                $specificTemplates,
            );

            $blockTemplates = get_block_templates(['slug__in' => $blockSlugs], 'wp_template');

            if ($blockTemplates !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Filter the post type archive title so browser `<title>` tags match custom heading settings.
     *
     * @param string $title
     * @param string $postType
     * @return string
     */
    public function filterArchiveTitle(string $title, string $postType): string
    {
        if ($postType === Production::POST_TYPE) {
            return Production::getArchiveHeading();
        }

        if ($postType === CastAndCrew::POST_TYPE) {
            return CastAndCrew::getArchiveHeading();
        }

        return $title;
    }

    /**
     * Override the theme's single template with CurtainCall's custom template
     *
     * @param string $template
     * @param string $type
     * @param array<int|string, string> $templates
     * @return string
     * @global WP_Post $post
     */
    public function loadSingleTemplates(string $template, string $type, array $templates): string
    {
        $postType = $this->getPostType();

        if ($postType === Production::POST_TYPE && !$this->themeHasTemplate($type, $templates)) {
            return View::path('frontend/single-ccwp_production.php');
        }

        if ($postType === CastAndCrew::POST_TYPE && !$this->themeHasTemplate($type, $templates)) {
            return View::path('frontend/single-ccwp_cast_and_crew.php');
        }

        return $template;
    }

    /**
     * Override the theme's archive template with CurtainCall's custom template
     *
     * @param string $template
     * @param string $type
     * @param array<int|string, string> $templates
     * @return string
     */
    public function loadArchiveTemplates(string $template, string $type, array $templates): string
    {
        if (is_post_type_archive(Production::POST_TYPE) && !$this->themeHasTemplate($type, $templates)) {
            return View::path('frontend/archive-ccwp_production.php');
        }

        if (is_post_type_archive(CastAndCrew::POST_TYPE) && !$this->themeHasTemplate($type, $templates)) {
            return View::path('frontend/archive-ccwp_cast_and_crew.php');
        }

        return $template;
    }

    /**
     * Get the current post-type
     *
     * @return string|null
     */
    private function getPostType(): ?string
    {
        /** @var WP_Post|array{post_type: string|null}|null $post */
        $post = get_post();

        if ($post instanceof WP_Post && isset($post->post_type)) {
            return $post->post_type;
        }

        if (is_array($post) && isset($post['post_type'])) {
            return $post['post_type'];
        }

        return null;
    }
}
