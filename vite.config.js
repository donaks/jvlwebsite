import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

/**
 * All built CSS, JS and fonts go into ONE folder: public/assets/
 *   public/assets/css/    stylesheets
 *   public/assets/js/     scripts
 *   public/assets/fonts/  self-hosted web fonts
 * Source files live in resources/css and resources/js.
 */
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            buildDirectory: 'assets',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: { base: null, includeAbsolute: false },
            },
        }),
        tailwindcss(),
    ],
    build: {
        assetsDir: '',
        rollupOptions: {
            output: {
                entryFileNames: 'js/[name]-[hash].js',
                chunkFileNames: 'js/[name]-[hash].js',
                assetFileNames: (asset) => {
                    const name = asset.names?.[0] ?? asset.name ?? '';
                    if (name.endsWith('.css')) return 'css/[name]-[hash][extname]';
                    if (/\.(woff2?|ttf|otf|eot)$/.test(name)) return 'fonts/[name]-[hash][extname]';
                    return 'img/[name]-[hash][extname]';
                },
            },
        },
    },
});
