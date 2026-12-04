<?php

/**
 * WordPress runtime constants for Mago static analysis (not loaded at runtime).
 */

define('ABSPATH', '/');
define('ARRAY_A', 'ARRAY_A');
define('ARRAY_N', 'ARRAY_N');
define('OBJECT', 'OBJECT');
define('OBJECT_K', 'OBJECT_K');
define('WP_DEBUG', (bool) getenv('WP_DEBUG'));
define('SCRIPT_DEBUG', (bool) getenv('SCRIPT_DEBUG'));
define('DOING_AUTOSAVE', (bool) getenv('DOING_AUTOSAVE'));
