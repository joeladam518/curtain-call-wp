<?php

declare(strict_types=1);

namespace CurtainCall\Support;

use CurtainCall\Exceptions\ViewDataNotValidException;
use CurtainCall\Exceptions\ViewNotFoundException;
use Illuminate\Support\Arr;
use Throwable;

class View
{
    protected static ?string $bufferedBlockFooter = null;
    protected array $data;
    protected string $path;

    /**
     * Render the active theme's header for both classic themes and block themes.
     *
     * @param string|null $name Optional classic header template name (e.g., 'single').
     * @return void
     */
    public static function renderHeader(?string $name = null): void
    {
        if (!function_exists('wp_is_block_theme') || !wp_is_block_theme()) {
            get_header($name);

            return;
        }

        // Render block template parts before wp_head() so block styles enqueue into <head>.
        $headerHtml = do_blocks('<!-- wp:template-part {"slug":"header","tagName":"header"} /-->');
        static::$bufferedBlockFooter = do_blocks('<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->');
        ?>
        <!DOCTYPE html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php bloginfo('charset'); ?>">
            <?php wp_head(); ?>
        </head>
        <body <?php body_class(); ?>>
        <?php wp_body_open(); ?>
        <div class="wp-site-blocks">
            <?php
            // @mago-ignore lint:no-unescaped-output
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by WordPress do_blocks() for block theme header template part.
            echo $headerHtml;
            ?>
        <?php
    }

    /**
     * Render the active theme's footer for both classic themes and block themes.
     *
     * @param string|null $name Optional classic footer template name (e.g., 'single').
     * @return void
     */
    public static function renderFooter(?string $name = null): void
    {
        if (!function_exists('wp_is_block_theme') || !wp_is_block_theme()) {
            get_footer($name);

            return;
        }

        $footerHtml = static::$bufferedBlockFooter ?? do_blocks(
            '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
        );
        static::$bufferedBlockFooter = null;
        ?>
            <?php
            // @mago-ignore lint:no-unescaped-output
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by WordPress do_blocks() for block theme footer template part.
            echo $footerHtml;
            ?>
        </div>
        <?php wp_footer(); ?>
        </body>
        </html>
        <?php
    }

    public function __construct(string $path, array $data = [])
    {
        $this->path = trim($path);
        $this->setData($data);
    }

    /**
     * @param string $path
     * @param array $data
     * @return self
     */
    public static function make(string $path, array $data = []): self
    {
        return new static($path, $data);
    }

    /**
     * @param string|null $path
     * @return string
     */
    public static function path(?string $path = null): string
    {
        $dirPath = trailingslashit(ccwp_plugin_path('views'));

        if (!$path) {
            return $dirPath;
        }

        return $dirPath . ltrim($path, '/');
    }

    /**
     * Compile the php template/partial into a html string
     *
     * @return string
     * @throws ViewDataNotValidException|ViewNotFoundException|Throwable
     */
    public function compile(): string
    {
        if (!file_exists($this->templatePath())) {
            throw new ViewNotFoundException(esc_html($this->templatePath()) . ' does not exist.');
        }

        try {
            $level = ob_get_level();
            ob_start();

            (function ($path) {
                if (!empty($this->data)) {
                    extract($this->data, EXTR_OVERWRITE);
                }

                include $path;
            })($this->templatePath());

            return ob_get_clean() ?: '';
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }
    }

    /**
     * @param string|null $key
     * @param mixed $default
     * @return mixed
     */
    public function getData(?string $key = null, $default = null)
    {
        return Arr::get($this->data, $key, $default);
    }

    /**
     * Render the template/partial into html
     *
     * @return void
     * @throws ViewDataNotValidException|ViewNotFoundException|Throwable
     */
    public function render(): void
    {
        // @mago-ignore lint:no-unescaped-output
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Compiled plugin template with escaped output inside.
        echo $this->compile();
    }

    /**
     * @param array $data
     * @return $this
     */
    public function setData(array $data = []): self
    {
        if (!empty($this->data) && Arr::isList($this->data)) {
            throw new ViewDataNotValidException('$data is not valid. You must provide an associative array.');
        }

        $this->data = $data;

        return $this;
    }

    /**
     * The absolute path to the template/partial.
     *
     * @return string
     */
    public function templatePath(): string
    {
        return static::path($this->path);
    }
}
