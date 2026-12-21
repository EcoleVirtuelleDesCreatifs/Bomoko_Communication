import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

// Bootstrap Icons déclare sa police en font-display: block (texte invisible jusqu'à 3 s) :
// passage en swap, comme les autres polices du site.
const fontDisplaySwap = {
    postcssPlugin: 'aq-font-display-swap',
    Declaration: { 'font-display': (decl) => { if (decl.value === 'block') decl.value = 'swap'; } },
};

export default defineConfig({
    css: { postcss: { plugins: [fontDisplaySwap] } },
    plugins: [
        laravel({
            input: ['resources/css/site.scss', 'resources/js/app.js'],
            ssr: 'resources/js/ssr.js',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: { base: null, includeAbsolute: false },
            },
        }),
    ],
});
