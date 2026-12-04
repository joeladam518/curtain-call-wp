<?php

declare(strict_types=1);

if (!defined('ABSPATH') || !defined('CCWP_PLUGIN_PATH')) {
    die;
}

/**
 * @var string $id
 * @var string $name
 * @var string $value
 * @var string|null $helpText
 */
?>

<div class="ccwp-input-wrap ccwp-css-field-wrap">
    <textarea
        class="large-text code ccwp-custom-css-editor"
        name="<?php echo esc_attr($name); ?>"
        id="<?php echo esc_attr($id); ?>"
        rows="12"
        spellcheck="false"
    ><?php echo esc_textarea($value); ?></textarea>
    <?php if ($helpText): ?>
        <p class="description">
            <?php echo esc_html($helpText); ?>
        </p>
    <?php endif; ?>
</div>
