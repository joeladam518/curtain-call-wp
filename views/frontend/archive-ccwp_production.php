<?php

declare(strict_types=1);

use CurtainCall\Models\Production;
use CurtainCall\Support\View;

if (!defined('ABSPATH')) {
    exit;
}

View::renderHeader();
?>

<div class="ccwp-main">
    <div class="ccwp-main-content-container">
        <h1 class="ccwp-page-heading"><?php echo esc_html(Production::getArchiveHeading()); ?></h1>
        <?php if (!have_posts()): ?>
            <div class="ccwp-container">
                <h2><?php esc_html_e('Sorry!', 'curtain-call-wp'); ?></h2>
                <p><?php esc_html_e(
                    'There are currently no productions in our directory. Please check back soon!',
                    'curtain-call-wp',
                ); ?></p>
            </div>
        <?php else: ?>
            <div class="ccwp-container">
                <?php
                $ccwp_partial_path = 'frontend/archive-production-section.php';

                View::make($ccwp_partial_path, [
                    'wp_query' => Production::getCurrentPosts(),
                    'chronological_state' => 'current',
                ])->render();

                View::make($ccwp_partial_path, [
                    'wp_query' => Production::getFuturePosts(),
                    'chronological_state' => 'future',
                ])->render();

                View::make($ccwp_partial_path, [
                    'wp_query' => Production::getPastPosts(),
                    'chronological_state' => 'past',
                ])->render();
                ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
View::renderFooter();
