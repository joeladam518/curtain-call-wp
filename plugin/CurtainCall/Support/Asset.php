<?php

declare(strict_types=1);

namespace CurtainCall\Support;

final class Asset
{
    private const HOT_RUNTIME_HANDLE = 'ccwp-webpack-runtime';

    /**
     * Load the generated WordPress asset manifest (.asset.php) for a built asset.
     *
     * @param string $relativePath Path relative to plugin/assets/ without extension (e.g. 'admin/curtain-call-wp-sidebar')
     * @return array{dependencies: list<string>, version: string}
     */
    public static function manifest(string $relativePath): array
    {
        $path = ccwp_plugin_path('assets/' . ltrim($relativePath, '/') . '.asset.php');

        if (is_file($path)) {
            /** @var mixed $asset */
            $asset = require $path;

            if (is_array($asset)) {
                /** @var list<string> $dependencies */
                $dependencies = isset($asset['dependencies']) && is_array($asset['dependencies'])
                    ? array_values(array_filter(
                        $asset['dependencies'],
                        static fn(mixed $dep): bool => is_string($dep),
                    ))
                    : [];
                $version = isset($asset['version']) && is_string($asset['version'])
                    ? $asset['version']
                    : self::fallbackVersion();

                return [
                    'dependencies' => $dependencies,
                    'version' => $version,
                ];
            }
        }

        return [
            'dependencies' => [],
            'version' => self::fallbackVersion(),
        ];
    }

    /**
     * Return true only when SCRIPT_DEBUG is enabled and the local HMR dev server is active.
     *
     * @return bool
     */
    public static function isHot(): bool
    {
        // @mago-ignore analysis:redundant-logical-operation
        return (
            defined('SCRIPT_DEBUG') &&
            SCRIPT_DEBUG === true &&
            is_file(ccwp_plugin_path('assets/.hot')) &&
            is_file(ccwp_plugin_path('assets/runtime.js'))
        );
    }

    /**
     * Prepare script dependencies, automatically enqueueing the HMR runtime when `npm run hot` is active.
     *
     * @param list<string> $dependencies
     * @return list<string>
     */
    public static function scriptDependencies(array $dependencies): array
    {
        if (!self::isHot()) {
            return $dependencies;
        }

        self::enqueueHotRuntime();

        if (!in_array(self::HOT_RUNTIME_HANDLE, $dependencies, true)) {
            array_unshift($dependencies, self::HOT_RUNTIME_HANDLE);
        }

        return $dependencies;
    }

    /**
     * Enqueue the tiny HMR client script for a CSS-only entry point during `npm run hot` so styles hot-swap live.
     *
     * @param string $styleHandle
     * @param string $relativePath Path relative to plugin/assets/ without extension
     * @return void
     */
    public static function enqueueStyleHmr(string $styleHandle, string $relativePath): void
    {
        if (!self::isHot()) {
            return;
        }

        $cleanPath = ltrim($relativePath, '/');
        if (!is_file(ccwp_plugin_path("assets/{$cleanPath}.js"))) {
            return;
        }

        $asset = self::manifest($cleanPath);
        wp_enqueue_script(
            "{$styleHandle}_hmr",
            ccwp_plugin_url("assets/{$cleanPath}.js"),
            self::scriptDependencies($asset['dependencies']),
            $asset['version'],
            true,
        );
    }

    /**
     * Enqueue the shared Webpack HMR runtime bundle generated in --hot mode.
     *
     * @return void
     */
    private static function enqueueHotRuntime(): void
    {
        if (wp_script_is(self::HOT_RUNTIME_HANDLE, 'enqueued')) {
            return;
        }

        $runtimeAsset = self::manifest('runtime');
        wp_enqueue_script(
            self::HOT_RUNTIME_HANDLE,
            ccwp_plugin_url('assets/runtime.js'),
            $runtimeAsset['dependencies'],
            $runtimeAsset['version'],
        );
    }

    /**
     * Fallback version when a generated manifest does not exist yet.
     *
     * @return string
     */
    private static function fallbackVersion(): string
    {
        return defined('CCWP_DEBUG') && CCWP_DEBUG === true ? (string) rand() : CCWP_PLUGIN_VERSION;
    }
}
