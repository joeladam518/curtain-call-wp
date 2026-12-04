<?php

declare(strict_types=1);

if (!defined('ABSPATH') || !defined('CCWP_PLUGIN_PATH')) {
    die;
}

/**
 * @var string $id
 * @var string $name
 * @var string $defaultColor
 * @var string|null $value
 * @var string|null $helpText
 */
?>

<div class="ccwp-input-wrap">
    <input
        type="text"
        class="ccwp-color-picker"
        name="<?php echo esc_attr($name); ?>"
        id="<?php echo esc_attr($id); ?>"
        <?php if ($defaultColor !== ''): ?>data-default-color="<?php echo esc_attr($defaultColor); ?>"<?php endif; ?>
        <?php if (!is_null($value) && $value !== ''): ?>value="<?php echo esc_attr($value); ?>"<?php endif; ?>
    >
    <?php if ($helpText || $defaultColor !== ''): ?>
        <p class="description">
            <?php if ($helpText): ?>
                <?php echo esc_html($helpText); ?>
            <?php endif; ?>
            <?php if ($defaultColor !== ''): ?>
                <span class="ccwp-default-color-hint">
                    <?php esc_html_e('Default:', CCWP_TEXT_DOMAIN); ?>
                    <span
                        class="ccwp-color-swatch"
                        style="background-color: <?php echo esc_attr($defaultColor); ?>;"
                        aria-hidden="true"
                    ></span><code><?php echo esc_html($defaultColor); ?></code>
                </span>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</div>
