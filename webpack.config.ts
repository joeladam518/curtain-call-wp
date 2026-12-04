import path from 'node:path';
import defaultConfig from '@wordpress/scripts/config/webpack.config.js';
import autoprefixer from 'autoprefixer';
import postcssCustomMedia from 'postcss-custom-media';
import postcssImport from 'postcss-import';
import postcssNesting from 'postcss-nesting';
import type {Configuration, RuleSetRule, RuleSetUseItem} from 'webpack';
import type {Configuration as DevServerConfiguration} from 'webpack-dev-server';
import RemoveEmptyScriptsPlugin from 'webpack-remove-empty-scripts';

type UseEntry = RuleSetUseItem | false | 0 | '' | null | undefined;
type PostcssPluginEntry = {postcssPlugin?: string};
type PostcssLoaderOptions = {
    postcssOptions?: {
        ident?: string;
        sourceMap?: boolean;
        plugins?: PostcssPluginEntry[];
    };
};
type WebpackConfiguration = Configuration & {
    devServer?: DevServerConfiguration;
};

const rootDir = import.meta.dirname;
const outDir = path.resolve(rootDir, 'plugin/assets');
const isProduction = process.env.NODE_ENV === 'production';
const isHot = process.argv.includes('--hot') && !isProduction;
const devServerPort = Number(process.env.WP_HMR_PORT ?? 8887);
const devServerOrigin = `http://localhost:${devServerPort}`;

const patchPostcssLoader = (useItem: UseEntry): UseEntry => {
    if (
        typeof useItem === 'object' &&
        useItem !== null &&
        typeof useItem.loader === 'string' &&
        useItem.loader.includes('postcss-loader')
    ) {
        const loaderOptions = typeof useItem.options === 'object' && useItem.options !== null
            ? (useItem.options as PostcssLoaderOptions)
            : undefined;
        const defaultPlugins = loaderOptions?.postcssOptions?.plugins ?? [];
        // Keep @wordpress/scripts's production cssnano plugin while supplying our PostCSS chain.
        const extraDefaultPlugins = defaultPlugins.filter(
            plugin => plugin.postcssPlugin !== 'postcss-import' && plugin.postcssPlugin !== 'autoprefixer',
        );

        return {
            ...useItem,
            options: {
                postcssOptions: {
                    ident: 'postcss',
                    sourceMap: !isProduction,
                    plugins: [
                        postcssImport(),
                        postcssNesting(),
                        postcssCustomMedia(),
                        autoprefixer(),
                        ...extraDefaultPlugins,
                    ],
                },
            },
        };
    }

    return useItem;
};

const rules = (defaultConfig.module?.rules ?? []).map((rule) => {
    if (rule && typeof rule === 'object' && Array.isArray(rule.use)) {
        return {
            ...rule,
            use: rule.use.map(patchPostcssLoader),
        } as RuleSetRule;
    }

    return rule;
});

const config: WebpackConfiguration = {
    ...defaultConfig,
    entry: {
        // Admin React bundles
        'admin/curtain-call-wp-castcrew-metaboxes': path.resolve(
            rootDir,
            'resources/js/admin/castcrew-metaboxes.tsx',
        ),
        'admin/curtain-call-wp-production-metaboxes': path.resolve(
            rootDir,
            'resources/js/admin/production-metaboxes.tsx',
        ),
        'admin/curtain-call-wp-sidebar': path.resolve(
            rootDir,
            'resources/js/admin/sidebar.tsx',
        ),
        // Stylesheets
        'admin/curtain-call-wp-admin': path.resolve(
            rootDir,
            'resources/styles/admin/plugin.css',
        ),
        'frontend/curtain-call-wp-frontend': path.resolve(
            rootDir,
            'resources/styles/frontend/plugin.css',
        ),
        'frontend/fontawesomefree': [
            '@fortawesome/fontawesome-free/css/fontawesome.css',
            '@fortawesome/fontawesome-free/css/brands.css',
            '@fortawesome/fontawesome-free/css/regular.css',
            '@fortawesome/fontawesome-free/css/solid.css',
        ],
    },
    output: {
        ...defaultConfig.output,
        path: outDir,
        filename: '[name].js',
        ...(isHot ? {publicPath: `${devServerOrigin}/`} : {}),
        clean: {
            keep: asset => (
                asset.endsWith('.gitignore') ||
                asset.endsWith('index.php') ||
                (isHot && asset === '.hot')
            ),
        },
    },
    resolve: {
        ...defaultConfig.resolve,
        alias: {
            ...(defaultConfig.resolve?.alias as Record<string, string> | undefined),
            '@js': path.resolve(rootDir, 'resources/js'),
            '@styles': path.resolve(rootDir, 'resources/styles'),
            '@images': path.resolve(rootDir, 'resources/images'),
        },
    },
    module: {
        ...defaultConfig.module,
        rules,
    },
    devServer: isHot
        ? {
            allowedHosts: 'all',
            client: {
                webSocketURL: `ws://localhost:${devServerPort}/ws`,
            },
            devMiddleware: {
                writeToDisk: true,
            },
            headers: {
                'Access-Control-Allow-Origin': '*',
            },
            host: 'localhost',
            hot: true,
            liveReload: false,
            port: devServerPort,
        }
        : undefined,
    plugins: [
        ...(defaultConfig.plugins ?? []),
        // Keep tiny JS stubs for CSS entries in --hot mode so CSS HMR can hot-swap stylesheets.
        ...(!isHot
            ? [
                new RemoveEmptyScriptsPlugin({
                    stage: RemoveEmptyScriptsPlugin.STAGE_AFTER_PROCESS_PLUGINS,
                }),
            ]
            : []),
    ],
};

export default config;
