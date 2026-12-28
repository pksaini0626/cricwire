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
        host: true,
        allowedHosts: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
        proxy: {
            '^(?!/@vite|/resources/|/node_modules/|/@id|/@fs|/__vite)': {
                target: 'http://127.0.0.1:8000',
                changeOrigin: false,
            },
        },
    },
});
