import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/landing-hero.js',
                'resources/js/landing-guide.js',
                'resources/js/portal.js',
                'resources/js/legal.js',
                'resources/css/auth-nav.css',
                'resources/js/auth-nav.js',
                'resources/css/filament/admin/theme.css',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
