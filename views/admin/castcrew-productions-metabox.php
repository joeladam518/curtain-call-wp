<?php

declare(strict_types=1);

use CurtainCall\Models\CastAndCrew;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @var string $wp_nonce
 * @var WP_Post $post
 * @var array $metabox
 * @var CastAndCrew|null $castcrew
 */

echo wp_kses($wp_nonce, [
    'input' => [
        'type' => true,
        'id' => true,
        'name' => true,
        'value' => true,
    ],
]);
?>
<div id="ccwp-cast-crew-productions-react-root"></div>
