<?php

declare(strict_types=1);

use CurtainCall\Models\CastAndCrew;
use CurtainCall\Models\Production;
use CurtainCall\Support\Str;
use CurtainCall\Support\View;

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
    $ccwp_castcrew = CastAndCrew::make($ccwp_post);
    $ccwp_full_name = $ccwp_castcrew->getFullName();
    $ccwp_birthplace = $ccwp_castcrew->getBirthPlace();
    $ccwp_cast_crew_url = get_post_type_archive_link(CastAndCrew::POST_TYPE) ?: home_url(
        '/' . CastAndCrew::getRewriteSlug(),
    );
    ?>
    <div class="ccwp-main">
        <div class="ccwp-main-content-container">
            <div class="ccwp-breadcrumbs">
                <a class="ccwp-breadcrumb" href="<?php echo esc_url(home_url('/')); ?>">
                    <?php esc_html_e('Home', 'curtain-call-wp'); ?>
                </a>
                <span class="ccwp-breadcrumb-spacer">/</span>
                <a class="ccwp-breadcrumb" href="<?php echo esc_url($ccwp_cast_crew_url); ?>">
                    <?php echo esc_html(CastAndCrew::getArchiveHeading()); ?>
                </a>
                <span class="ccwp-breadcrumb-spacer">/</span>
                <span class="ccwp-breadcrumb">
                    <?php echo esc_html($ccwp_full_name); ?>
                </span>
            </div>

            <article id="post-<?php echo esc_attr((string) $ccwp_castcrew->ID); ?>" <?php post_class(); ?>>
                <section class="ccwp-section castcrew-profile-section">
                    <?php if ($ccwp_castcrew->hasImage()): ?>
                        <div class="castcrew-headshot">
                            <?php $ccwp_castcrew->theImage('full'); ?>
                        </div>
                    <?php endif; ?>

                    <div class="castcrew-profile">
                        <h1 class="ccwp-page-heading"><?php echo esc_html($ccwp_full_name); ?></h1>

                        <?php if (isset($ccwp_castcrew->self_title)): ?>
                            <h3 class="castcrew-title">
                                <?php echo esc_html($ccwp_castcrew->self_title); ?>
                            </h3>
                        <?php endif; ?>

                        <?php if ($ccwp_birthplace): ?>
                            <p class="castcrew-birthplace">
                                <?php echo esc_html($ccwp_birthplace); ?>
                            </p>
                        <?php endif; ?>

                        <?php if (isset($ccwp_castcrew->fun_fact)): ?>
                            <p class="castcrew-fun-fact">
                                <?php echo esc_html($ccwp_castcrew->fun_fact); ?>
                            </p>
                        <?php endif; ?>

                        <div class="castcrew-bio">
                            <?php if (!empty($ccwp_castcrew->post_content)): ?>
                                <?php $ccwp_castcrew->theContent(); ?>
                            <?php endif; ?>
                        </div>

                        <?php if (isset($ccwp_castcrew->website_link) || $ccwp_castcrew->hasSocialMedia()): ?>
                            <h4 class="connect-with-castcrew"><?php echo esc_html(sprintf(
                                /* translators: %s: cast or crew member's first name */
                                __('Connect with %s!', 'curtain-call-wp'),
                                $ccwp_castcrew->name_first,
                            )); ?></h4>
                        <?php endif; ?>

                        <?php if (isset($ccwp_castcrew->website_link)): ?>
                            <div class="castcrew-website">
                                <a href="<?php echo esc_url($ccwp_castcrew->website_link); ?>">
                                    <?php echo esc_html(Str::stripHttp($ccwp_castcrew->website_link)); ?>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($ccwp_castcrew->hasSocialMedia()): ?>
                            <div class="castcrew-social">
                                <?php if (isset($ccwp_castcrew->facebook_link)): ?>
                                    <a href="<?php echo esc_url($ccwp_castcrew->facebook_link); ?>">
                                        <i class="fab fa-facebook-f"></i>
                                    </a>
                                <?php endif; ?>

                                <?php if (isset($ccwp_castcrew->instagram_link)): ?>
                                    <a href="<?php echo esc_url($ccwp_castcrew->instagram_link); ?>">
                                        <i class="fab fa-instagram"></i>
                                    </a>
                                <?php endif; ?>

                                <?php if (isset($ccwp_castcrew->twitter_link)): ?>
                                    <a href="<?php echo esc_url($ccwp_castcrew->twitter_link); ?>">
                                        <i class="fab fa-twitter"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <?php
                $ccwp_shown_productions = [];
                $ccwp_productions = $ccwp_castcrew->getProductions();
                $ccwp_roles_by_pid = CastAndCrew::rolesByProductionId($ccwp_productions);
                ?>

                <?php if (!empty($ccwp_productions)): ?>
                    <section class="ccwp-section ccwp-directory-section">
                        <div class="ccwp-directory-list castcrew-production-list">
                            <h2><?php echo esc_html(Production::getArchiveHeading()); ?></h2>

                            <div class="ccwp-container">
                                <?php foreach ($ccwp_productions as $ccwp_production): ?>
                                    <?php if (in_array($ccwp_production->ID, $ccwp_shown_productions, true)): ?>
                                        <?php continue; ?>
                                    <?php endif; ?>

                                    <div class="production-wrapper">
                                        <div class="production-poster">
                                            <?php if ($ccwp_production->hasImage()): ?>
                                                <a href="<?php $ccwp_production->thePermalink(); ?>">
                                                    <?php $ccwp_production->theImage('full'); ?>
                                                </a>
                                            <?php endif; ?>
                                        </div>

                                        <div class="production-details">
                                            <div class="production-name">
                                                <a href="<?php $ccwp_production->thePermalink(); ?>">
                                                    <?php echo esc_html($ccwp_production->name); ?>
                                                </a>
                                            </div>

                                            <div class="castcrew-role">
                                                <p><?php
                                                echo esc_html(implode(
                                                    ', ',
                                                    $ccwp_roles_by_pid[$ccwp_production->ID] ?? [],
                                                ));
                                                ?></p>
                                            </div>

                                            <div class="production-dates">
                                                <p><?php echo esc_html(
                                                    $ccwp_production->getFormattedShowDates(),
                                                ); ?></p>
                                            </div>
                                        </div>
                                    </div>

                                    <?php $ccwp_shown_productions[] = $ccwp_production->ID; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
            </article>
        </div>
    </div>
<?php endwhile; ?>

<?php
View::renderFooter('single');
