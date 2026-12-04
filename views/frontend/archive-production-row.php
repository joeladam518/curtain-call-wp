<?php

declare(strict_types=1);

use CurtainCall\Models\Production;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @var string $chronological_state
 * @var Production $production
 */

$ccwp_production_excerpt = $production->getExcerpt();
$ccwp_ticket_url = $production->getTicketUrl();
?>

<div class="productions-directory-row">
    <div class="production-poster">
        <?php if ($production->hasImage()): ?>
            <a href="<?php $production->thePermalink(); ?>">
                <?php $production->theImage('full'); ?>
            </a>
        <?php endif; ?>
    </div>

    <div class="production-details">
        <div class="production-name-container">
            <h3 class="production-name">
                <a href="<?php $production->thePermalink(); ?>">
                    <?php echo esc_html($production->name); ?>
                </a>
            </h3>
            <?php if ($chronological_state !== 'past' && !empty($ccwp_ticket_url)): ?>
                <a href="<?php echo esc_url(
                    $ccwp_ticket_url,
                ); ?>" class="ccwp-btn" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('Get Tickets', 'curtain-call-wp'); ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="ccwp-container">
            <?php if ($chronological_state === 'current'): ?>
                <div>
                    <span class="now-showing"><?php esc_html_e('Now Showing', 'curtain-call-wp'); ?></span>
            <?php endif; ?>

            <span class="production-dates">
                <?php echo esc_html($production->getFormattedShowDates()); ?>
            </span>

            <?php if ($chronological_state === 'current'): ?>
                </div>
                <div>
            <?php endif; ?>

            <?php if (isset($production->show_times)): ?>
                <span class="production-times">
                    <?php echo esc_html($production->show_times); ?>
                </span>
            <?php endif; ?>

            <?php if (isset($production->venue)): ?>
                <span class="production-venue">
                    <?php echo esc_html($production->venue); ?>
                </span>
            <?php endif; ?>

            <?php if ($chronological_state === 'current'): ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($ccwp_production_excerpt)): ?>
            <div class="production-excerpt">
                <?php echo esc_html($ccwp_production_excerpt); ?>
            </div>
        <?php endif; ?>
    </div>
</div>
