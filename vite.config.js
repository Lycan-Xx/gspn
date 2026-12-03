import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Public site + member area (Tailwind 4 + daisyUI 5, GSPN theme)
                'resources/css/app.css',
                'resources/js/app.js',
                // Home page hero map (loaded only on /)
                'resources/js/home.js',
                // Filament admin panel (Filament's own theme, no daisyUI)
                'resources/css/filament/admin/theme.css',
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
