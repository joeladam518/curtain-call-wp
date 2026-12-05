declare module '@wordpress/scripts/config/webpack.config.js' {
    import type {Configuration} from 'webpack';

    const config: Configuration;
    export default config;
}

declare module 'postcss-import' {
    import type {PluginCreator} from 'postcss';

    const postcssImport: PluginCreator<Record<string, unknown>>;
    export default postcssImport;
}
