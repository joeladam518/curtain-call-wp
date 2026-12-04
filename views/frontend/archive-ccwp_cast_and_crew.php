<?php

declare(strict_types=1);

use CurtainCall\Models\CastAndCrew;
use CurtainCall\Support\Str;
use CurtainCall\Support\View;

if (!defined('ABSPATH')) {
    exit;
}

$ccwp_query = CastAndCrew::getPosts();
$ccwp_alpha_indexes = CastAndCrew::getAlphaIndexes($ccwp_query);
$ccwp_current_alpha_index = null;
$ccwp_previous_alpha_index = null;

View::renderHeader();
?>

<div class="ccwp-main">
    <div class="ccwp-main-content-container">
        <h1 class="ccwp-page-heading">
            <?php echo esc_html(CastAndCrew::getArchiveHeading()); ?>
        </h1>
        <?php if (!$ccwp_query->have_posts()): ?>
            <div class="ccwp-container">
                <h2><?php esc_html_e('Sorry!', 'curtain-call-wp'); ?></h2>
                <p><?php esc_html_e(
                    'There are currently no cast or crew members in our directory. Please check back soon!',
                    'curtain-call-wp',
                ); ?></p>
            </div>
        <?php else: ?>
            <div class="ccwp-alphabet-navigation">
                <?php foreach (Str::alphabet() as $ccwp_letter): ?>
                    <?php if (in_array($ccwp_letter, $ccwp_alpha_indexes, true)): ?>
                        <a href="#<?php echo esc_attr($ccwp_letter); ?>"><?php echo esc_html($ccwp_letter); ?></a>
                    <?php else: ?>
                        <span><?php echo esc_html($ccwp_letter); ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <div class="ccwp-container ccwp-alphabet-container">
                <?php while ($ccwp_query->have_posts()): ?>
                    <?php
                    $ccwp_query->the_post();
                    /** @var WP_Post $ccwp_post */
                    $ccwp_post = get_post();
                    $ccwp_castcrew = CastAndCrew::make($ccwp_post);
                    ?>
                    <?php if (isset($ccwp_castcrew->name_last)): ?>
                        <?php $ccwp_current_alpha_index = Str::firstLetter($ccwp_castcrew->name_last, 'upper'); ?>
                        <?php if ($ccwp_current_alpha_index !== $ccwp_previous_alpha_index): ?>
                            <?php if ($ccwp_previous_alpha_index !== null): ?>
                                </div>
                            <?php endif; ?>
                            <h3 class="ccwp-alphabet-header" id="<?php echo esc_attr($ccwp_current_alpha_index); ?>">
                                <?php echo esc_html($ccwp_current_alpha_index); ?>
                            </h3>
                            <div class="ccwp-row mb-5">
                        <?php endif; ?>

                        <div class="castcrew-wrapper">
                            <?php if ($ccwp_castcrew->hasImage()): ?>
                                <div class="castcrew-headshot">
                                    <a href="<?php $ccwp_castcrew->thePermalink(); ?>">
                                        <?php $ccwp_castcrew->theImage(); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div class="castcrew-details">
                                <h3 class="castcrew-name">
                                    <a href="<?php $ccwp_castcrew->thePermalink(); ?>">
                                        <?php echo esc_html($ccwp_castcrew->getFullName()); ?>
                                    </a>
                                </h3>
                                <?php if (!empty($ccwp_castcrew->self_title)): ?>
                                    <h5 class="castcrew-self-title">
                                        <?php echo esc_html($ccwp_castcrew->self_title); ?>
                                    </h5>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php $ccwp_previous_alpha_index = $ccwp_current_alpha_index; ?>
                    <?php endif; ?>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
View::renderFooter();
