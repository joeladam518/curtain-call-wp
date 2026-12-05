<?php

declare(strict_types=1);

namespace CurtainCall\Controllers;

use CurtainCall\Data\CastCrewData;
use CurtainCall\Data\ProductionData;
use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\Production;
use CurtainCall\Support\Asset;
use CurtainCall\Support\Date;
use CurtainCall\Support\Str;
use Illuminate\Support\Collection;
use Throwable;
use WP_Post;

final class AdminController
{
    /**
     * Register the stylesheets for the admin area.
     *
     * @return void
     */
    public function enqueueStyles(): void
    {
        if (!$this->isCurtainCallScreen()) {
            return;
        }

        $handle = CCWP_PLUGIN_NAME . '_admin_metaboxes';
        $src = ccwp_plugin_url('assets/admin/curtain-call-admin.css');
        $asset = Asset::manifest('admin/curtain-call-admin');

        wp_enqueue_style($handle, $src, ['wp-components'], $asset['version']);
        wp_style_add_data($handle, 'rtl', 'replace');
        Asset::enqueueStyleHmr($handle, 'admin/curtain-call-admin');
    }

    /**
     * Register the JavaScript for the Classic Editor admin area.
     *
     * @return void
     */
    public function enqueueScripts(): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->base !== 'post') {
            return;
        }

        if (method_exists($screen, 'is_block_editor') && $screen->is_block_editor()) {
            return;
        }

        $postType = $this->getPostType();

        switch ($postType) {
            case CastAndCrew::POST_TYPE:
                $this->enqueueCastCrewPostScripts();
                break;
            case Production::POST_TYPE:
                $this->enqueueProductionPostScripts();
                break;
        }
    }

    /**
     * Enqueue assets for the block editor (Gutenberg)
     * @return void
     */
    public function enqueueEditorAssets(): void
    {
        $postType = $this->getPostType();

        if (!$postType || $postType !== Production::POST_TYPE && $postType !== CastAndCrew::POST_TYPE) {
            return;
        }

        $sidebarHandle = CCWP_PLUGIN_NAME . '_editor_sidebar';
        $sidebarSrc = ccwp_plugin_url('assets/admin/curtain-call-sidebar.js');
        $asset = Asset::manifest('admin/curtain-call-sidebar');
        wp_enqueue_script(
            $sidebarHandle,
            $sidebarSrc,
            Asset::scriptDependencies($asset['dependencies']),
            $asset['version'],
            true,
        );
        wp_set_script_translations($sidebarHandle, CCWP_TEXT_DOMAIN);

        // Provide REST base, nonce, and default settings to the block editor script
        wp_localize_script($sidebarHandle, 'CCWP_SETTINGS', [
            'root' => esc_url_raw(rest_url()),
            'nonce' => wp_create_nonce('wp_rest'),
            'defaultTicketUrl' => $this->getDefaultTicketUrl(),
        ]);
    }

    /**
     * Set the post's title based on the information provided in the metaboxes.
     *
     * NOTE: This filter fires on every post save regardless of what type it is. It
     *       is extremely important that we return as early as possible if the data doesn't
     *       belong to a ccwp post.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $postArr
     * @return array<string, mixed>
     */
    public function setTitleOnPostSave(array $data, array $postArr): array
    {
        if (!isset($postArr['action']) || $postArr['action'] !== 'editpost') {
            return $data;
        }

        $postType = $postArr['post_type'] ?? $this->getPostType() ?? null;

        switch ($postType) {
            case CastAndCrew::POST_TYPE:
                $title = $this->getCastCrewPostTitle($postArr);
                $data['post_name'] = sanitize_title($title);
                $data['post_title'] = $title;
                break;
            case Production::POST_TYPE:
                $title = $this->getProductionPostTitle($postArr);
                $data['post_name'] = sanitize_title($title);
                $data['post_title'] = $title;
                break;
        }

        return $data;
    }

    /**
     * Enqueue scripts and data for the cast/crew metaboxes.
     *
     * @return void
     */
    private function enqueueCastCrewPostScripts(): void
    {
        /** @var WP_Post|null $post */
        $post = get_post();

        $castcrewMetaboxesHandle = CCWP_PLUGIN_NAME . '_admin_castcrew_metaboxes';
        $castcrewMetaboxesSrc = ccwp_plugin_url('assets/admin/curtain-call-castcrew-metaboxes.js');
        $asset = Asset::manifest('admin/curtain-call-castcrew-metaboxes');
        wp_enqueue_script(
            $castcrewMetaboxesHandle,
            $castcrewMetaboxesSrc,
            Asset::scriptDependencies($asset['dependencies']),
            $asset['version'],
            true,
        );
        wp_set_script_translations($castcrewMetaboxesHandle, CCWP_TEXT_DOMAIN);

        try {
            $castCrew = $post ? CastAndCrew::make($post) : null;
        } catch (Throwable) {
            $castCrew = null;
        }

        if ($castCrew) {
            /** @var string|null $birthday */
            $birthday = ccwp_get_custom_field('_ccwp_cast_crew_birthday', $castCrew->ID);
            $castCrewDetails = [
                'ID' => $castCrew->ID,
                'name_first' => ccwp_get_custom_field('_ccwp_cast_crew_name_first', $castCrew->ID),
                'name_last' => ccwp_get_custom_field('_ccwp_cast_crew_name_last', $castCrew->ID),
                'self_title' => ccwp_get_custom_field('_ccwp_cast_crew_self_title', $castCrew->ID),
                'birthday' => $birthday ? Date::reformat($birthday, 'Y-m-d') : '',
                'hometown' => ccwp_get_custom_field('_ccwp_cast_crew_hometown', $castCrew->ID),
                'website_link' => ccwp_get_custom_field('_ccwp_cast_crew_website_link', $castCrew->ID),
                'facebook_link' => ccwp_get_custom_field('_ccwp_cast_crew_facebook_link', $castCrew->ID),
                'instagram_link' => ccwp_get_custom_field('_ccwp_cast_crew_instagram_link', $castCrew->ID),
                'twitter_link' => ccwp_get_custom_field('_ccwp_cast_crew_twitter_link', $castCrew->ID),
                'fun_fact' => ccwp_get_custom_field('_ccwp_cast_crew_fun_fact', $castCrew->ID),
            ];
        } else {
            $castCrewDetails = null;
        }

        try {
            /** @var WP_Post[] $posts */
            $posts = Production::getPosts()->posts;
            /** @var array<int, array{label: string, value: string}> $options */
            $options = collect($posts)
                ->map(static fn(WP_Post $post) => Production::make($post))
                ->map(static function (Production $production): array {
                    $baseName = $production->name ?: $production->post_title;
                    $year = $production->date_start ? Date::reformat($production->date_start, 'Y') : null;
                    $label = $year ? "{$baseName} ({$year})" : $baseName;

                    return [
                        'label' => $label,
                        'value' => (string) $production->ID,
                    ];
                })
                ->sortBy('label')
                ->values()
                ->all();
        } catch (Throwable) {
            /** @var array<int, array{label: string, value: string}> $options */
            $options = [];
        }

        try {
            /** @var list<array<string, mixed>> $productions */
            $productions = collect($castCrew?->getProductions() ?? [])
                ->map(static fn(Production $production) => ProductionData::fromProduction($production))
                ->values()
                ->toArray();
        } catch (Throwable $e) {
            /** @var list<array<string, mixed>> $productions */
            $productions = [];
        }

        wp_localize_script($castcrewMetaboxesHandle, 'CCWP_DATA', [
            'initialDetails' => $castCrewDetails,
            'options' => $options,
            'productions' => $productions,
        ]);
    }

    /**
     * Enqueue scripts and data for the production metaboxes.
     *
     * @return void
     */
    private function enqueueProductionPostScripts(): void
    {
        /** @var WP_Post|null $post */
        $post = get_post();
        $productionMetaboxesHandle = CCWP_PLUGIN_NAME . '_admin_production_metaboxes';
        $productionMetaboxesSrc = ccwp_plugin_url('assets/admin/curtain-call-production-metaboxes.js');
        $asset = Asset::manifest('admin/curtain-call-production-metaboxes');
        wp_enqueue_script(
            $productionMetaboxesHandle,
            $productionMetaboxesSrc,
            Asset::scriptDependencies($asset['dependencies']),
            $asset['version'],
            true,
        );
        wp_set_script_translations($productionMetaboxesHandle, CCWP_TEXT_DOMAIN);

        try {
            $production = $post ? Production::make($post) : null;
        } catch (Throwable) {
            $production = null;
        }

        if ($production) {
            $dateStart = ccwp_get_custom_field('_ccwp_production_date_start', $production->ID);
            $dateEnd = ccwp_get_custom_field('_ccwp_production_date_end', $production->ID);
            $productionDetails = [
                'ID' => $production->ID,
                'name' => ccwp_get_custom_field('_ccwp_production_name', $production->ID),
                'date_start' => $dateStart ? Date::reformat($dateStart, 'Y-m-d') : '',
                'date_end' => $dateEnd ? Date::reformat($dateEnd, 'Y-m-d') : '',
                'show_times' => ccwp_get_custom_field('_ccwp_production_show_times', $production->ID),
                'ticket_url' => ccwp_get_custom_field('_ccwp_production_ticket_url', $production->ID),
                'venue' => ccwp_get_custom_field('_ccwp_production_venue', $production->ID),
            ];
        } else {
            $productionDetails = null;
        }

        try {
            /** @var array<int, array{label: string, value: string}> $options */
            $options = collect($production?->getCastCrewNames() ?? [])
                ->map(static fn(string $name, string|int $id) => ['label' => $name, 'value' => (string) $id])
                ->sortBy('label')
                ->values()
                ->all();
        } catch (Throwable) {
            /** @var array<int, array{label: string, value: string}> $options */
            $options = [];
        }

        try {
            /** @var array<string, array<string, mixed>> $members */
            $members = collect($production?->getCastAndCrew() ?? [])
                ->map(static fn(CastAndCrew $member) => CastCrewData::fromCastCrew($member))
                ->groupBy('type')
                ->map(static fn(Collection $group) => $group->values()->toArray())
                ->toArray();
        } catch (Throwable $exception) {
            /** @var array<string, array<string, mixed>> $members */
            $members = [];
        }

        wp_localize_script($productionMetaboxesHandle, 'CCWP_DATA', [
            'initialDetails' => $productionDetails,
            'options' => $options,
            'cast' => $members['cast'] ?? [],
            'crew' => $members['crew'] ?? [],
            'defaultTicketUrl' => $this->getDefaultTicketUrl(),
        ]);
    }

    /**
     * Generate a post-title for a cast/crew post.
     *
     * @param array<string, mixed> $postArr
     * @return string
     */
    private function getCastCrewPostTitle(array $postArr): string
    {
        /** @var list<string> $titleParts */
        $titleParts = [];

        if (isset($postArr['ccwp_name_first']) && is_string($postArr['ccwp_name_first'])) {
            $firstName = trim(sanitize_text_field(wp_unslash($postArr['ccwp_name_first'])));
            if ($firstName !== '') {
                $titleParts[] = $firstName;
            }
        }

        if (isset($postArr['ccwp_name_last']) && is_string($postArr['ccwp_name_last'])) {
            $lastName = trim(sanitize_text_field(wp_unslash($postArr['ccwp_name_last'])));
            if ($lastName !== '') {
                $titleParts[] = $lastName;
            }
        }

        $postId = isset($postArr['ID']) && is_scalar($postArr['ID']) ? (string) $postArr['ID'] : '0';

        return empty($titleParts)
            ? "Untitled Curtain Call Cast/Crew - {$postId}"
            : Str::stripExtraSpaces(implode(' ', $titleParts));
    }

    /**
     * Generate a post-title for a production post.
     *
     * @param array<string, mixed> $postArr
     * @return string
     */
    private function getProductionPostTitle(array $postArr): string
    {
        /** @var list<string> $titleParts */
        $titleParts = [];

        if (isset($postArr['ccwp_production_name']) && is_string($postArr['ccwp_production_name'])) {
            $productionName = trim(sanitize_text_field(wp_unslash($postArr['ccwp_production_name'])));
            if ($productionName !== '') {
                $titleParts[] = $productionName;
                if (isset($postArr['ccwp_date_start']) && is_string($postArr['ccwp_date_start'])) {
                    $dateStart = Date::toCarbon(sanitize_text_field(wp_unslash($postArr['ccwp_date_start'])));
                    if ($dateStart) {
                        $titleParts[] = '-';
                        $titleParts[] = $dateStart->format('Y');
                    }
                }
            }
        }

        $postId = isset($postArr['ID']) && is_scalar($postArr['ID']) ? (string) $postArr['ID'] : '0';

        return empty($titleParts)
            ? "Untitled Curtain Call Production - {$postId}"
            : Str::stripExtraSpaces(implode(' ', $titleParts));
    }

    /**
     * Determine whether the current admin screen belongs to Curtain Call.
     *
     * @return bool
     */
    private function isCurtainCallScreen(): bool
    {
        $screen = get_current_screen();

        if ($screen && $screen->id === 'toplevel_page_ccwp-settings') {
            return true;
        }

        $postType = $this->getPostType();

        return $postType === Production::POST_TYPE || $postType === CastAndCrew::POST_TYPE;
    }

    /**
     * Read the configured default ticket URL option.
     *
     * @return string
     */
    private function getDefaultTicketUrl(): string
    {
        $url = get_option('ccwp_default_ticket_url', '');

        return is_string($url) ? $url : '';
    }

    /**
     * Get the post-type from the current screen or post.
     *
     * @return string|null
     */
    private function getPostType(): ?string
    {
        $screen = get_current_screen();

        if ($screen?->post_type) {
            return $screen?->post_type;
        }

        /** @var WP_Post|array{post_type: string|null}|null $post */
        $post = get_post();

        if ($post instanceof WP_Post && isset($post->post_type)) {
            return $post->post_type;
        }

        if (is_array($post) && isset($post['post_type'])) {
            return $post['post_type'];
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post type detection for admin script enqueueing.
        if (isset($_GET['post_type'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post type detection for admin script enqueueing.
            return sanitize_text_field(wp_unslash((string) $_GET['post_type']));
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post type detection for admin script enqueueing.
        if (isset($_GET['post'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post type detection for admin script enqueueing.
            return get_post_type((int) $_GET['post']) ?: null;
        }

        return null;
    }
}
