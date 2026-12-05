<?php

declare(strict_types=1);

namespace CurtainCall\LifeCycle;

use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\Production;
use Override;

class Deactivator implements LifeCycleHook
{
    #[Override]
    public static function run(): void
    {
        unregister_post_type(CastAndCrew::POST_TYPE);
        unregister_post_type(Production::POST_TYPE);
        unregister_taxonomy(Production::SEASONS_TAXONOMY);
        unregister_setting('ccwp-settings', 'ccwp_default_ticket_url');
        unregister_setting('ccwp-settings', 'ccwp_heading_productions');
        unregister_setting('ccwp-settings', 'ccwp_slug_productions');
        unregister_setting('ccwp-settings', 'ccwp_heading_cast_and_crew');
        unregister_setting('ccwp-settings', 'ccwp_slug_cast_and_crew');
        unregister_setting('ccwp-settings', 'ccwp_color_link_highlight');
        unregister_setting('ccwp-settings', 'ccwp_color_button_background');
        unregister_setting('ccwp-settings', 'ccwp_color_button_text');
        unregister_setting('ccwp-settings', 'ccwp_color_heading');
        unregister_setting('ccwp-settings', 'ccwp_color_text');
        unregister_setting('ccwp-settings', 'ccwp_color_text_muted');
        unregister_setting('ccwp-settings', 'ccwp_color_border');
        unregister_setting('ccwp-settings', 'ccwp_color_surface');
        unregister_setting('ccwp-settings', 'ccwp_color_surface_text');
        unregister_setting('ccwp-settings', 'ccwp_custom_css');
        flush_rewrite_rules(false);
    }
}
