import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        port: 5173,
        // HMR-клиент в браузере подключается по проброшенному на хост порту
        hmr: {
            host: 'localhost',
        },
        watch: {
            // bind-mount на macOS/Windows не отдаёт inotify-события — нужен polling
            usePolling: true,
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
