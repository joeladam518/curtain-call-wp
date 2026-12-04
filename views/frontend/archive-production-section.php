<?php

declare(strict_types=1);

use CurtainCall\Models\Production;
use CurtainCall\Support\View;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @var string $chronological_state
 * @var WP_Query $wp_query
 */

$wp_query->rewind_posts();
?>

<?php if ($wp_query->post_count > 0): ?>
    <div class="ccwp-section ccwp-<?php echo esc_attr($chronological_state); ?>-productions-section">
        <?php if ($chronological_state === 'future'): ?>
            <h2><?php esc_html_e('Upcoming Shows', 'curtain-call-wp'); ?></h2>
        <?php elseif ($chronological_state === 'past'): ?>
            <h2><?php esc_html_e('Production History', 'curtain-call-wp'); ?></h2>
        <?php endif; ?>

        <?php
        while ($wp_query->have_posts()) {
            $wp_query->the_post();
            /** @var WP_Post $ccwp_post */
            $ccwp_post = get_post();
            View::make('frontend/archive-production-row.php', [
                'chronological_state' => $chronological_state,
                'production' => Production::make($ccwp_post),
            ])->render();
        }
        $wp_query->reset_postdata();
        ?>
    </div>
<?php endif;
