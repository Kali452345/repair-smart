import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // Public bundle only. The counter entry is added under resources/counter
            // in F07-01. Filament manages its own panel assets and must stay out of
            // this entry.
            input: [
                'resources/css/public.css',
                'resources/css/device-label.css',
                'resources/css/filament/workspace.css',
                'resources/js/public.js',
                'resources/counter/counter.css',
                'resources/counter/main.ts',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
