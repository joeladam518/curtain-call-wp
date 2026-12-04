<?php

declare(strict_types=1);

use CurtainCall\Models\Production;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @var string $wp_nonce
 * @var WP_Post $post
 * @var array $metabox
 * @var Production|null $production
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
<div id="ccwp-production-cast-crew-react-root"></div>
