import fs from 'node:fs';
import path from 'node:path';
import process from 'node:process';
import webpack, {type Stats} from 'webpack';
import WebpackDevServer from 'webpack-dev-server';
import config from '../webpack.config.ts';

const isHot = process.argv.includes('--hot');
const isWatch = process.argv.includes('--watch');
const outDir = config.output?.path ?? path.resolve(import.meta.dirname, '../plugin/assets');
const hotMarkerPath = path.join(outDir, '.hot');

const removeHotMarker = (): void => {
    if (fs.existsSync(hotMarkerPath)) {
        fs.rmSync(hotMarkerPath, {force: true});
    }
};

const reportStats = (err: Error | null | undefined, stats: Stats | undefined): boolean => {
    if (err) {
        console.error(err.stack || err.message);
        return false;
    }

    if (!stats) {
        return true;
    }

    const output = stats.toString({
        colors: process.stdout.isTTY,
        chunks: false,
        modules: false,
        children: false,
    });

    if (output) {
        process.stdout.write(`${output}\n`);
    }

    return !stats.hasErrors();
};

const compiler = webpack(config);

if (isHot) {
    const devServerOptions = config.devServer ?? {};
    const port = devServerOptions.port ?? 8887;
    const server = new WebpackDevServer(devServerOptions, compiler);

    fs.mkdirSync(outDir, {recursive: true});
    fs.writeFileSync(hotMarkerPath, `http://localhost:${String(port)}\n`, 'utf8');

    const shutdown = async (): Promise<void> => {
        removeHotMarker();
        await server.stop();
        process.exit(0);
    };

    process.on('SIGINT', () => {
        void shutdown();
    });
    process.on('SIGTERM', () => {
        void shutdown();
    });
    process.on('exit', removeHotMarker);

    await server.start();
} else if (isWatch) {
    removeHotMarker();
    compiler.watch({}, (err, stats) => {
        reportStats(err, stats);
    });
} else {
    removeHotMarker();
    compiler.run((err, stats) => {
        const ok = reportStats(err, stats);

        compiler.close((closeErr) => {
            if (closeErr) {
                console.error(closeErr);
                process.exitCode = 1;
                return;
            }

            if (!ok) {
                process.exitCode = 1;
            }
        });
    });
}
