import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                // Editorial display serif with optical sizing.
                bunny('Fraunces', {
                    weights: [300, 400, 500],
                    preload: [{ weight: 300, style: 'normal' }],
                }),
                // Humanist sans for Latin body copy and UI.
                bunny('IBM Plex Sans', {
                    weights: [400, 500, 600],
                    preload: [{ weight: 400, style: 'normal' }],
                }),
                // Arabic display and body. The 'arabic' subset must be named:
                // the plugin downloads only 'latin' by default.
                bunny('Alexandria', {
                    weights: [300, 400, 500, 600],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weight: 400, style: 'normal' }],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**', '**/_db/**'],
        },
    },
    build: {
        cssMinify: 'lightningcss',
    },
});
