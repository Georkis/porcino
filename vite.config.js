import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

const devOrigin = process.env.VITE_DEV_ORIGIN || 'http://localhost:5174';
const devUrl = new URL(devOrigin);
const devPort = Number(devUrl.port || 5174);

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        vue(),
    ],
    server: {
        host: '0.0.0.0',
        port: devPort,
        strictPort: true,
        origin: devOrigin,
        cors: true,
        hmr: {
            host: devUrl.hostname,
            clientPort: devPort,
        },
        watch: {
            usePolling: process.env.VITE_USE_POLLING === '1',
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
