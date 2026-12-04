<?php

declare(strict_types=1);

use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\Production;
use CurtainCall\Support\View;
use Illuminate\Support\Collection;

if (!defined('ABSPATH')) {
    exit;
}

View::renderHeader('single');
?>

<?php while (have_posts()): ?>
    <?php
    the_post();
    /** @var WP_Post $ccwp_post */
    $ccwp_post = get_post();
    $ccwp_production = Production::make($ccwp_post);
    $ccwp_production_name = $ccwp_production->name ?? get_the_title();
    /** @var array{cast: CastAndCrew[], crew: CastAndCrew[]} $ccwp_production_cast_crew */
    $ccwp_production_cast_crew = collect($ccwp_production->getCastAndCrew())
        ->groupBy('ccwp_join.type')
        ->map(static fn(Collection $grouped) => $grouped->values()->all())
        ->all();
    $ccwp_ticket_link = $ccwp_production->getTicketUrl();
    $ccwp_gallery = $ccwp_production->getGallery();
    $ccwp_productions_url = get_post_type_archive_link(Production::POST_TYPE) ?: home_url(
        '/' . Production::getRewriteSlug(),
    );
    ?>
    <div class="ccwp-main">
        <div class="ccwp-main-content-container">
            <div class="ccwp-breadcrumbs">
                <a class="ccwp-breadcrumb" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('Home', 'curtain-call-wp'); ?>
                </a>
                <span class="ccwp-breadcrumb-spacer">/</span>
                <a class="ccwp-breadcrumb" href="<?php echo esc_url($ccwp_productions_url); ?>">
                    <?php echo esc_html(Production::getArchiveHeading()); ?>
                </a>
                <span class="ccwp-breadcrumb-spacer">/</span>
                <span class="ccwp-breadcrumb">
                    <?php echo esc_html($ccwp_production_name); ?>
                </span>
            </div>

            <article id="post-<?php echo esc_attr((string) $ccwp_production->ID); ?>" <?php post_class(); ?>>
                <section class="ccwp-section ccwp-production-info-section">
                    <!-- info about the production -->
                    <div class="ccwp-container">
                        <div class="ccwp-row mb-4">
                            <?php if ($ccwp_production->hasImage()): ?>
                                <div class="ccwp-production-poster">
                                    <?php $ccwp_production->theImage('full'); ?>
                                </div>
                            <?php endif; ?>

                            <div class="show-info">
                                <h1 class="ccwp-page-heading">
                                    <?php echo esc_html($ccwp_production_name); ?>
                                </h1>
                                <div class="show-dates-container">
                                    <?php if ($ccwp_production->isCurrent()): ?>
                                        <div class="now-showing-label">
                                            <?php esc_html_e('Now Showing', 'curtain-call-wp'); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="ccwp-row">
                                        <div class="show-dates">
                                            <?php echo esc_html($ccwp_production->getFormattedShowDates()); ?>
                                        </div>
                                        <?php if (!$ccwp_production->isPast() && !empty($ccwp_ticket_link)): ?>
                                            <a
                                                class="ccwp-btn"
                                                href="<?php echo esc_url($ccwp_ticket_link); ?>"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                <?php esc_html_e('Get Tickets', 'curtain-call-wp'); ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (isset($ccwp_production->show_times)): ?>
                                    <p class="show-times"><?php echo esc_html($ccwp_production->show_times); ?></p>
                                <?php endif; ?>
                                <?php if (isset($ccwp_production->venue)): ?>
                                    <p class="show-venue"><?php echo esc_html($ccwp_production->venue); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="ccwp-row mb-4">
                            <?php if (!empty($ccwp_production->post_content)): ?>
                                <div class="ccwp-post-content show-summary">
                                    <?php $ccwp_production->theContentWithoutGallery(); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <!-- Production images -->
                    <?php if (!empty($ccwp_gallery)): ?>
                        <div class="ccwp-post-photo-gallery ccwp-production-photo-gallery">
                            <?php $ccwp_production->theGallery(); ?>
                        </div>
                    <?php endif; ?>
                </section>

                <?php if (!empty($ccwp_production_cast_crew['cast']) || !empty($ccwp_production_cast_crew['crew'])): ?>
                    <section class="ccwp-section ccwp-directory-section">
                        <?php foreach ($ccwp_production_cast_crew as $ccwp_pcc_type => $ccwp_pcc_array): ?>
                            <div class="ccwp-directory-list production-<?php echo esc_attr($ccwp_pcc_type); ?>-list">
                                <h2><?php echo esc_html(ucfirst($ccwp_pcc_type)); ?></h2>
                                <div class="ccwp-container">
                                    <?php /** @var CastAndCrew $ccwp_castcrew_member */ ?>
                                    <?php foreach ($ccwp_pcc_array as $ccwp_castcrew_member): ?>
                                        <div class="castcrew-wrapper">
                                            <?php if ($ccwp_castcrew_member->hasImage()): ?>
                                                <div class="castcrew-headshot">
                                                    <a href="<?php $ccwp_castcrew_member->thePermalink(); ?>">
                                                        <?php $ccwp_castcrew_member->theImage(); ?>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                            <div class="castcrew-details">
                                                <div class="castcrew-name">
                                                    <a href="<?php $ccwp_castcrew_member->thePermalink(); ?>">
                                                        <?php echo esc_html($ccwp_castcrew_member->getFullName()); ?>
                                                    </a>
                                                </div>
                                                <div class="castcrew-role">
                                                    <p>
                                                        <?php echo esc_html(
                                                            $ccwp_castcrew_member->getJoinRole() ?? '',
                                                        ); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>
            </article>
        </div>
    </div>
<?php endwhile; ?>

<?php
View::renderFooter('single');
