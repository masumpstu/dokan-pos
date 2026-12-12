import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Fonts are bundled from @fontsource (no Google/Bunny CDN), so the app works offline and on any host.
export default defineConfig({
    plugins: [
        laravel({ input: ['resources/css/app.css', 'resources/js/app.js'], refresh: true }),
        tailwindcss(),
    ],
    build: { chunkSizeWarningLimit: 1200 },
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
});
