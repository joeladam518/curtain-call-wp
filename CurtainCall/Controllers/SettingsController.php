<?php

declare(strict_types=1);

namespace CurtainCall\Controllers;

use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\Production;
use CurtainCall\Support\View;
use Illuminate\Support\Arr;
use Throwable;

final class SettingsController
{
    /**
     * Option keys that control CPT rewrite slugs (changes trigger a deferred rewrite flush).
     *
     * @var list<string>
     */
    public const SLUG_OPTIONS = [
        'ccwp_slug_productions',
        'ccwp_slug_cast_and_crew',
    ];

    /**
     * Internal flag option used to flush rewrite rules on the next init after a slug change.
     */
    public const FLUSH_REWRITE_OPTION = 'ccwp_flush_rewrite_rules';

    /**
     * Map of color option keys to their corresponding CSS custom properties.
     *
     * @var array<string, string>
     */
    public const COLOR_OPTIONS = [
        'ccwp_color_link_highlight' => '--ccwp-link-highlight',
        'ccwp_color_button_background' => '--ccwp-button-background-color',
        'ccwp_color_button_text' => '--ccwp-button-text-color',
        'ccwp_color_heading' => '--ccwp-heading-color',
        'ccwp_color_text' => '--ccwp-text-color',
        'ccwp_color_text_muted' => '--ccwp-text-muted',
        'ccwp_color_border' => '--ccwp-border-color',
        'ccwp_color_surface' => '--ccwp-surface-color',
        'ccwp_color_surface_text' => '--ccwp-surface-text-color',
    ];

    private ?string $pageHook = null;

    /**
     * Create the admin settings page and register the admin settings
     *
     * @return void
     */
    public function registerSettings(): void
    {
        $this->registerLinksSettings();
        $this->registerUrlSettings();
        $this->registerColorSettings();
        $this->registerCustomCssSettings();
    }

    /**
     * Register the Links settings section and fields.
     *
     * @return void
     */
    private function registerLinksSettings(): void
    {
        add_settings_section(
            'ccwp_default_links',
            __('Links', 'curtain-call-wp'),
            [$this, 'renderLinksSectionHeader'],
            'ccwp',
        );

        register_setting('ccwp-settings', 'ccwp_default_ticket_url', [
            'type' => 'string',
            'description' => __(
                'The default tickets URL to use if no production ticket URL is defined.',
                'curtain-call-wp',
            ),
            'sanitize_callback' => static fn(mixed $value): string => (
                is_string($value)
                    ? esc_url_raw($value, ['http', 'https'])
                    : ''
            ),
            'show_in_rest' => false,
            'default' => '',
        ]);

        add_settings_field(
            'ccwp_default_ticket_url',
            __('Default Tickets URL', 'curtain-call-wp'),
            [$this, 'renderTextField'],
            'ccwp',
            'ccwp_default_links',
            [
                'label_for' => 'ccwp_default_ticket_url',
                'input-name' => 'ccwp_default_ticket_url',
                'input-placeholder' => 'https://tickets.example.com/events',
                'input-classes' => ['regular-text', 'ltr'],
                'input-help-text' => __(
                    'Used for the "Get Tickets" link when no specific production ticket URL is provided.',
                    'curtain-call-wp',
                ),
            ],
        );
    }

    /**
     * Register the Headings & URLs settings section and fields.
     *
     * @return void
     */
    private function registerUrlSettings(): void
    {
        add_settings_section(
            'ccwp_urls',
            __('Headings & URLs', 'curtain-call-wp'),
            [$this, 'renderUrlsSectionHeader'],
            'ccwp',
        );

        add_settings_field(
            'ccwp_subheading_productions',
            __('Productions', 'curtain-call-wp'),
            [$this, 'renderSubheadingField'],
            'ccwp',
            'ccwp_urls',
            [
                'class' => 'ccwp-settings-subheading-row',
            ],
        );

        register_setting('ccwp-settings', 'ccwp_heading_productions', [
            'type' => 'string',
            'description' => __(
                'Custom heading and breadcrumb label for the Productions archive.',
                'curtain-call-wp',
            ),
            'sanitize_callback' => [self::class, 'sanitizeHeading'],
            'show_in_rest' => false,
            'default' => '',
        ]);

        add_settings_field(
            'ccwp_heading_productions',
            __('Heading', 'curtain-call-wp'),
            [$this, 'renderTextField'],
            'ccwp',
            'ccwp_urls',
            [
                'label_for' => 'ccwp_heading_productions',
                'input-name' => 'ccwp_heading_productions',
                'input-placeholder' => __('Productions', 'curtain-call-wp'),
                'input-classes' => ['regular-text'],
                'input-help-text' => __(
                    'Page heading, browser title, and breadcrumb label (e.g. Gigs, Shows, Events). Leave empty to use "Productions".',
                    'curtain-call-wp',
                ),
            ],
        );

        register_setting('ccwp-settings', 'ccwp_slug_productions', [
            'type' => 'string',
            'description' => __(
                'Custom URL slug for the Productions archive and single pages.',
                'curtain-call-wp',
            ),
            'sanitize_callback' => [self::class, 'sanitizeSlug'],
            'show_in_rest' => false,
            'default' => '',
        ]);

        add_settings_field(
            'ccwp_slug_productions',
            __('URL Slug', 'curtain-call-wp'),
            [$this, 'renderTextField'],
            'ccwp',
            'ccwp_urls',
            [
                'label_for' => 'ccwp_slug_productions',
                'input-name' => 'ccwp_slug_productions',
                'input-placeholder' => Production::DEFAULT_SLUG,
                'input-classes' => ['regular-text', 'ltr'],
                'input-help-text' => sprintf(
                    /* translators: 1: current archive URL, 2: default slug */
                    __(
                        'Current URL: %1$s (e.g. gigs, shows, events). Leave empty to use "%2$s".',
                        'curtain-call-wp',
                    ),
                    home_url('/' . Production::getRewriteSlug() . '/'),
                    Production::DEFAULT_SLUG,
                ),
            ],
        );

        add_settings_field(
            'ccwp_subheading_cast_and_crew',
            __('Cast & Crew', 'curtain-call-wp'),
            [$this, 'renderSubheadingField'],
            'ccwp',
            'ccwp_urls',
            [
                'class' => 'ccwp-settings-subheading-row',
            ],
        );

        register_setting('ccwp-settings', 'ccwp_heading_cast_and_crew', [
            'type' => 'string',
            'description' => __(
                'Custom heading and breadcrumb label for the Cast & Crew archive.',
                'curtain-call-wp',
            ),
            'sanitize_callback' => [self::class, 'sanitizeHeading'],
            'show_in_rest' => false,
            'default' => '',
        ]);

        add_settings_field(
            'ccwp_heading_cast_and_crew',
            __('Heading', 'curtain-call-wp'),
            [$this, 'renderTextField'],
            'ccwp',
            'ccwp_urls',
            [
                'label_for' => 'ccwp_heading_cast_and_crew',
                'input-name' => 'ccwp_heading_cast_and_crew',
                'input-placeholder' => __('Cast and Crew', 'curtain-call-wp'),
                'input-classes' => ['regular-text'],
                'input-help-text' => __(
                    'Page heading, browser title, and breadcrumb label (e.g. Talent, Company, Artists). Leave empty to use "Cast and Crew".',
                    'curtain-call-wp',
                ),
            ],
        );

        register_setting('ccwp-settings', 'ccwp_slug_cast_and_crew', [
            'type' => 'string',
            'description' => __(
                'Custom URL slug for the Cast & Crew archive and single pages.',
                'curtain-call-wp',
            ),
            'sanitize_callback' => [self::class, 'sanitizeCastAndCrewSlug'],
            'show_in_rest' => false,
            'default' => '',
        ]);

        add_settings_field(
            'ccwp_slug_cast_and_crew',
            __('URL Slug', 'curtain-call-wp'),
            [$this, 'renderTextField'],
            'ccwp',
            'ccwp_urls',
            [
                'label_for' => 'ccwp_slug_cast_and_crew',
                'input-name' => 'ccwp_slug_cast_and_crew',
                'input-placeholder' => CastAndCrew::DEFAULT_SLUG,
                'input-classes' => ['regular-text', 'ltr'],
                'input-help-text' => sprintf(
                    /* translators: 1: current archive URL, 2: default slug */
                    __(
                        'Current URL: %1$s (e.g. talent, company, artists). Leave empty to use "%2$s".',
                        'curtain-call-wp',
                    ),
                    home_url('/' . CastAndCrew::getRewriteSlug() . '/'),
                    CastAndCrew::DEFAULT_SLUG,
                ),
            ],
        );
    }

    /**
     * Register the Colors settings section and brand color fields.
     *
     * @return void
     */
    private function registerColorSettings(): void
    {
        add_settings_section(
            'ccwp_colors',
            __('Colors', 'curtain-call-wp'),
            [$this, 'renderColorsSectionHeader'],
            'ccwp',
        );

        $colorFields = [
            'ccwp_color_link_highlight' => [
                'label' => __('Link Highlight Color', 'curtain-call-wp'),
                'description' => __('The color used for link highlights on hover.', 'curtain-call-wp'),
                'default_picker' => '#e74c3c',
                'help' => __(
                    'Color used for link hover states. Leave empty to use the default.',
                    'curtain-call-wp',
                ),
            ],
            'ccwp_color_button_background' => [
                'label' => __('Button Background Color', 'curtain-call-wp'),
                'description' => __('The background color for buttons.', 'curtain-call-wp'),
                'default_picker' => '#e74c3c',
                'help' => __(
                    'Background color for "Get Tickets" buttons. Leave empty to use the default.',
                    'curtain-call-wp',
                ),
            ],
            'ccwp_color_button_text' => [
                'label' => __('Button Text Color', 'curtain-call-wp'),
                'description' => __('The text color for buttons.', 'curtain-call-wp'),
                'default_picker' => '#ffffff',
                'help' => __(
                    'Text color for "Get Tickets" buttons. Leave empty to use the default.',
                    'curtain-call-wp',
                ),
            ],
            'ccwp_color_heading' => [
                'label' => __('Heading & Name Color', 'curtain-call-wp'),
                'description' => __(
                    'Color used for section headings, production titles, and cast & crew names.',
                    'curtain-call-wp',
                ),
                'default_picker' => '',
                'help' => __(
                    'Applies to headings, production titles, and cast & crew names. Leave empty to inherit from your theme.',
                    'curtain-call-wp',
                ),
            ],
            'ccwp_color_text' => [
                'label' => __('Text Color', 'curtain-call-wp'),
                'description' => __('Primary body text color inside Curtain Call WP templates.', 'curtain-call-wp'),
                'default_picker' => '',
                'help' => __(
                    'Applies to dates, show times, venues, and body text. Leave empty to inherit from your theme.',
                    'curtain-call-wp',
                ),
            ],
            'ccwp_color_text_muted' => [
                'label' => __('Muted Text Color', 'curtain-call-wp'),
                'description' => __('Secondary and subtle label color.', 'curtain-call-wp'),
                'default_picker' => '',
                'help' => __(
                    'Applies to secondary labels, subtitles, and inactive alphabet links. Leave empty to adapt automatically to your theme.',
                    'curtain-call-wp',
                ),
            ],
            'ccwp_color_border' => [
                'label' => __('Border & Divider Color', 'curtain-call-wp'),
                'description' => __('Color used for horizontal dividers and section borders.', 'curtain-call-wp'),
                'default_picker' => '',
                'help' => __(
                    'Applies to section dividers on archive and single pages. Leave empty to adapt automatically to your theme.',
                    'curtain-call-wp',
                ),
            ],
            'ccwp_color_surface' => [
                'label' => __('Section Banner Background', 'curtain-call-wp'),
                'description' => __(
                    'Background color for section banners such as Production History.',
                    'curtain-call-wp',
                ),
                'default_picker' => '',
                'help' => __(
                    'Background for section banners (e.g., Production History). Leave empty to adapt automatically to your theme.',
                    'curtain-call-wp',
                ),
            ],
            'ccwp_color_surface_text' => [
                'label' => __('Section Banner Text', 'curtain-call-wp'),
                'description' => __('Text color for section banners such as Production History.', 'curtain-call-wp'),
                'default_picker' => '',
                'help' => __(
                    'Text color inside section banners. Leave empty to inherit from your theme.',
                    'curtain-call-wp',
                ),
            ],
        ];

        foreach ($colorFields as $optionName => $field) {
            register_setting('ccwp-settings', $optionName, [
                'type' => 'string',
                'description' => $field['description'],
                'sanitize_callback' => static fn(mixed $value): string => is_string($value)
                    ? sanitize_hex_color($value) ?? ''
                    : '',
                'show_in_rest' => false,
                'default' => '',
            ]);

            add_settings_field(
                $optionName,
                $field['label'],
                [$this, 'renderColorField'],
                'ccwp',
                'ccwp_colors',
                [
                    'label_for' => $optionName,
                    'input-name' => $optionName,
                    'input-default-color' => $field['default_picker'],
                    'input-help-text' => $field['help'],
                ],
            );
        }
    }

    /**
     * Register the Custom CSS settings section and editor field.
     *
     * @return void
     */
    private function registerCustomCssSettings(): void
    {
        add_settings_section(
            'ccwp_custom_css_section',
            __('Custom CSS', 'curtain-call-wp'),
            [$this, 'renderCustomCssSectionHeader'],
            'ccwp',
        );

        register_setting('ccwp-settings', 'ccwp_custom_css', [
            'type' => 'string',
            'description' => __(
                'Custom CSS appended after Curtain Call WP frontend styles.',
                'curtain-call-wp',
            ),
            'sanitize_callback' => [self::class, 'sanitizeCustomCss'],
            'show_in_rest' => false,
            'default' => '',
        ]);

        add_settings_field(
            'ccwp_custom_css',
            __('Additional Styles', 'curtain-call-wp'),
            [$this, 'renderCssField'],
            'ccwp',
            'ccwp_custom_css_section',
            [
                'label_for' => 'ccwp_custom_css',
                'input-name' => 'ccwp_custom_css',
                'input-help-text' => __(
                    'Loaded right after the plugin stylesheet and color variables. Target .ccwp-main or override --ccwp-* custom properties.',
                    'curtain-call-wp',
                ),
            ],
        );
    }

    /**
     * Sanitize a heading/label option.
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitizeHeading(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        return trim(sanitize_text_field($value));
    }

    /**
     * Sanitize a URL slug option (single path segment, lowercase URL-safe characters).
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitizeSlug(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        return sanitize_title(trim($value, " \t\n\r\0\x0B/"));
    }

    /**
     * Sanitize the Cast & Crew URL slug and prevent collisions with the Productions slug.
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitizeCastAndCrewSlug(mixed $value): string
    {
        $sanitized = self::sanitizeSlug($value);
        $effectiveCastCrewSlug = $sanitized !== '' ? $sanitized : CastAndCrew::DEFAULT_SLUG;
        $effectiveProductionSlug = Production::getRewriteSlug();

        if ($effectiveCastCrewSlug === $effectiveProductionSlug) {
            add_settings_error(
                'ccwp_slug_cast_and_crew',
                'ccwp_slug_collision',
                __('Productions and Cast & Crew cannot use the same URL slug.', 'curtain-call-wp'),
            );

            $previous = get_option('ccwp_slug_cast_and_crew', '');

            return is_string($previous) ? $previous : '';
        }

        return $sanitized;
    }

    /**
     * Flag rewrite rules to be flushed on the next request after CPTs re-register with updated slugs.
     *
     * @return void
     */
    public static function scheduleRewriteFlush(): void
    {
        update_option(self::FLUSH_REWRITE_OPTION, '1', false);
    }

    /**
     * Flush rewrite rules once after a slug option changes (runs on init after CPT registration).
     *
     * @return void
     */
    public static function maybeFlushRewriteRules(): void
    {
        if (get_option(self::FLUSH_REWRITE_OPTION) !== '1') {
            return;
        }

        delete_option(self::FLUSH_REWRITE_OPTION);
        flush_rewrite_rules(false);
    }

    /**
     * Sanitize custom CSS safely while preserving valid CSS syntax (e.g., child combinators `>` and quotes).
     *
     * @param mixed $value
     * @return string
     */
    public static function sanitizeCustomCss(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $css = wp_kses_no_null($value);
        $css = wp_strip_all_tags($css);
        $css = str_ireplace('</style', '', $css);

        return trim($css);
    }

    /**
     * Register the top-level Curtain Call WP settings page
     *
     * @return void
     */
    public function addPluginSettingsPage(): void
    {
        $this->pageHook = add_menu_page(
            __('Curtain Call WP', 'curtain-call-wp'),
            __('Curtain Call WP', 'curtain-call-wp'),
            'manage_options',
            'ccwp-settings',
            [$this, 'renderPluginSettingsPage'],
            'dashicons-tickets-alt',
            null,
        );
    }

    /**
     * Add a quick "Settings" link to the plugin row on the Plugins screen.
     *
     * @param array<int|string, string> $links
     * @return array<int|string, string>
     */
    public function addPluginActionLinks(array $links): array
    {
        $settingsLink = sprintf(
            '<a href="%s">%s</a>',
            esc_url(admin_url('admin.php?page=ccwp-settings')),
            esc_html__('Settings', 'curtain-call-wp'),
        );

        array_unshift($links, $settingsLink);

        return $links;
    }

    /**
     * Enqueue styles for the settings page
     *
     * @return void
     */
    public function enqueueStyles(): void
    {
        if (!$this->isSettingsPage()) {
            return;
        }

        wp_enqueue_style('wp-color-picker');
    }

    /**
     * Enqueue scripts for the settings page
     *
     * @return void
     */
    public function enqueueScripts(): void
    {
        if (!$this->isSettingsPage()) {
            return;
        }

        wp_enqueue_script('wp-color-picker');

        $colorPickerScript = <<<'JS'
            jQuery(function($) {
                $('.ccwp-color-picker').wpColorPicker();
            });
            JS;

        wp_add_inline_script('wp-color-picker', $colorPickerScript);

        $codeEditorSettings = wp_enqueue_code_editor(['type' => 'text/css']);

        if ($codeEditorSettings !== false) {
            $encodedSettings = wp_json_encode($codeEditorSettings);

            if (is_string($encodedSettings)) {
                $codeEditorScript = sprintf(
                    'jQuery(function($) { var field = $("#ccwp_custom_css"); if (field.length && wp.codeEditor) { wp.codeEditor.initialize(field, %s); } });',
                    $encodedSettings,
                );

                wp_add_inline_script('code-editor', $codeEditorScript);
            }
        }
    }

    /**
     * Check if the current page is the plugin settings page
     *
     * @return bool
     */
    private function isSettingsPage(): bool
    {
        $screen = get_current_screen();

        if ($screen === null) {
            return false;
        }

        if ($this->pageHook !== null) {
            return $screen->id === $this->pageHook;
        }

        return $screen->id === 'toplevel_page_ccwp-settings';
    }

    /**
     * @return void
     * @throws Throwable
     */
    public function renderPluginSettingsPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        View::make('admin/settings-page.php')->render();
    }

    public function renderLinksSectionHeader(): void
    {
        // do nothing
    }

    /**
     * Render an empty cell for visual subheading rows inside a settings section.
     *
     * @return void
     */
    public function renderSubheadingField(): void
    {
        // Subheading text is rendered in the row's <th> label.
    }

    public function renderUrlsSectionHeader(): void
    { ?>
        <p><?php echo esc_html(__(
            'Customize the page headings and URL slugs for your Productions and Cast & Crew archives. Permalinks update automatically when you save (update any manual custom menu links to match).',
            'curtain-call-wp',
        )); ?></p>
        <?php }

    public function renderColorsSectionHeader(): void
    { ?>
        <p><?php echo esc_html(__(
            'Customize the colors used throughout the plugin\'s frontend templates. Leave any field empty to inherit your active theme\'s colors.',
            'curtain-call-wp',
        )); ?></p>
        <?php }

    public function renderCustomCssSectionHeader(): void
    { ?>
        <p><?php echo esc_html(__(
            'Add custom CSS to fine-tune Curtain Call WP templates without editing your theme.',
            'curtain-call-wp',
        )); ?></p>
        <?php }

    /**
     * Render a color picker field on the settings page
     *
     * @param array<string, mixed> $args
     * @return void
     * @throws Throwable
     */
    public function renderColorField(array $args): void
    {
        /** @var string|null $name */
        $name = Arr::get($args, 'input-name');
        $optionValue = is_string($name) && $name !== '' ? (string) get_option($name, '') : '';

        View::make('admin/color-field.php', [
            'name' => $name,
            'id' => Arr::get($args, 'label_for'),
            'defaultColor' => Arr::get($args, 'input-default-color', ''),
            'helpText' => Arr::get($args, 'input-help-text'),
            'value' => $optionValue,
        ])->render();
    }

    /**
     * Render a CSS editor field on the settings page
     *
     * @param array<string, mixed> $args
     * @return void
     * @throws Throwable
     */
    public function renderCssField(array $args): void
    {
        /** @var string|null $name */
        $name = Arr::get($args, 'input-name');
        $optionValue = is_string($name) && $name !== '' ? (string) get_option($name, '') : '';

        View::make('admin/css-field.php', [
            'name' => $name,
            'id' => Arr::get($args, 'label_for'),
            'helpText' => Arr::get($args, 'input-help-text'),
            'value' => $optionValue,
        ])->render();
    }

    /**
     * Generic function to render a simple text field on the settings page
     *
     * @param array<string, mixed> $args
     * @return void
     * @throws Throwable
     */
    public function renderTextField(array $args): void
    {
        /** @var string|null $name */
        $name = Arr::get($args, 'input-name');
        /** @var string|null $optionValue */
        $optionValue = is_string($name) && $name !== '' ? get_option($name, null) : null;

        View::make('admin/text-field.php', [
            'name' => $name,
            'id' => Arr::get($args, 'label_for'),
            'classes' => Arr::get($args, 'input-classes', []),
            'placeholder' => Arr::get($args, 'input-placeholder'),
            'required' => Arr::get($args, 'input-required', false),
            'readonly' => Arr::get($args, 'input-readonly', false),
            'helpText' => Arr::get($args, 'input-help-text'),
            'value' => $optionValue,
        ])->render();
    }
}
