<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../../');
}

if (!defined('CCWP_PLUGIN_NAME')) {
    define('CCWP_PLUGIN_NAME', 'CurtainCall');
}

if (!defined('CCWP_PLUGIN_VERSION')) {
    define('CCWP_PLUGIN_VERSION', '0.8.1');
}

if (!defined('CCWP_PLUGIN_PATH')) {
    define('CCWP_PLUGIN_PATH', dirname(__DIR__, 2) . '/');
}

if (!defined('CCWP_TEXT_DOMAIN')) {
    define('CCWP_TEXT_DOMAIN', 'curtain-call');
}

if (!defined('CCWP_DEBUG')) {
    define('CCWP_DEBUG', false);
}

if (!defined('ARRAY_A')) {
    define('ARRAY_A', 'ARRAY_A');
}

if (!defined('OBJECT')) {
    define('OBJECT', 'OBJECT');
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/functions.php';

if (!class_exists('WP_Post')) {
    class WP_Post
    {
        public int $ID = 0;
        public string $post_author = '0';
        public string $post_date = '0000-00-00 00:00:00';
        public string $post_date_gmt = '0000-00-00 00:00:00';
        public string $post_content = '';
        public string $post_title = '';
        public string $post_excerpt = '';
        public string $post_status = 'publish';
        public string $comment_status = 'closed';
        public string $ping_status = 'closed';
        public string $post_password = '';
        public string $post_name = '';
        public string $to_ping = '';
        public string $pinged = '';
        public string $post_modified = '0000-00-00 00:00:00';
        public string $post_modified_gmt = '0000-00-00 00:00:00';
        public string $post_content_filtered = '';
        public int $post_parent = 0;
        public string $guid = '';
        public int $menu_order = 0;
        public string $post_type = 'post';
        public string $post_mime_type = '';
        public string $comment_count = '0';
        public ?string $filter = null;

        /**
         * @param array<string, mixed>|object $props
         */
        public function __construct(array|object $props = [])
        {
            foreach ((array) $props as $key => $value) {
                $this->{$key} = $value;
            }
        }
    }
}

if (!class_exists('WP_Error')) {
    class WP_Error
    {
        /** @var array<string|int, list<string>> */
        public array $errors = [];

        /** @var array<string|int, mixed> */
        public array $error_data = [];

        public function __construct(string|int $code = '', string $message = '', mixed $data = '')
        {
            if ($code === '') {
                return;
            }

            $this->errors[$code][] = $message;

            if ($data !== '') {
                $this->error_data[$code] = $data;
            }
        }

        public function get_error_code(): string|int
        {
            $codes = array_keys($this->errors);

            return $codes[0] ?? '';
        }

        public function get_error_message(string|int $code = ''): string
        {
            if ($code === '') {
                $code = $this->get_error_code();
            }

            return $this->errors[$code][0] ?? '';
        }

        public function get_error_data(string|int $code = ''): mixed
        {
            if ($code === '') {
                $code = $this->get_error_code();
            }

            return $this->error_data[$code] ?? null;
        }
    }
}

if (!class_exists('WP_REST_Request')) {
    class WP_REST_Request
    {
        /** @var array<string, mixed> */
        private array $params;

        /**
         * @param array<string, mixed> $params
         */
        public function __construct(array $params = [])
        {
            $this->params = $params;
        }

        public function get_param(string $key): mixed
        {
            return $this->params[$key] ?? null;
        }

        public function has_param(string $key): bool
        {
            return array_key_exists($key, $this->params);
        }

        public function set_param(string $key, mixed $value): void
        {
            $this->params[$key] = $value;
        }

        /**
         * @return array<string, mixed>
         */
        public function get_params(): array
        {
            return $this->params;
        }
    }
}

if (!class_exists('WP_REST_Response')) {
    class WP_REST_Response
    {
        public mixed $data;
        public int $status;

        public function __construct(mixed $data = null, int $status = 200)
        {
            $this->data = $data;
            $this->status = $status;
        }

        public function get_data(): mixed
        {
            return $this->data;
        }

        public function get_status(): int
        {
            return $this->status;
        }
    }
}

if (!class_exists('WP_REST_Server')) {
    class WP_REST_Server
    {
        public const string READABLE = 'GET';
        public const string CREATABLE = 'POST';
        public const string EDITABLE = 'POST, PUT, PATCH';
        public const string DELETABLE = 'DELETE';
        public const string ALLMETHODS = 'GET, POST, PUT, PATCH, DELETE';
    }
}

if (!class_exists('WP_Screen')) {
    class WP_Screen
    {
        public string $id = '';
        public string $base = '';
        public string $post_type = '';
        public bool $is_block_editor = false;

        public function is_block_editor(): bool
        {
            return $this->is_block_editor;
        }
    }
}

if (!class_exists('wpdb')) {
    class wpdb
    {
        public string $prefix = 'wp_';
        public string $posts = 'wp_posts';
        public string $postmeta = 'wp_postmeta';

        public function prepare(string $query, mixed ...$args): string
        {
            return $query;
        }

        /**
         * @return array<int, mixed>
         */
        public function get_results(string $query = '', string $output = OBJECT): array
        {
            return [];
        }

        public function get_row(string $query = '', string $output = OBJECT, int $y = 0): mixed
        {
            return null;
        }

        public function get_var(string $query = '', int $x = 0, int $y = 0): mixed
        {
            return null;
        }

        public function flush(): void
        {
        }

        /**
         * @param array<string, mixed> $data
         * @param array<int, string>|string|null $format
         */
        public function insert(string $table, array $data, array|string|null $format = null): int|false
        {
            return 1;
        }

        /**
         * @param array<string, mixed> $data
         * @param array<string, mixed> $where
         * @param array<int, string>|string|null $format
         * @param array<int, string>|string|null $where_format
         */
        public function update(
            string $table,
            array $data,
            array $where,
            array|string|null $format = null,
            array|string|null $where_format = null,
        ): int|false {
            return 1;
        }

        /**
         * @param array<string, mixed> $where
         * @param array<int, string>|string|null $where_format
         */
        public function delete(string $table, array $where, array|string|null $where_format = null): int|false
        {
            return 1;
        }
    }
}

\CurtainCall\Models\CurtainCallPost::setPostAttributes();
