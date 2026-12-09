import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Public : les 4 feuilles de besyp-refonte (famille « refonte ») et la feuille Tailwind compilée de la famille « site »
// (besyp-site.css) reprises TELLES QUELLES (même ordre que le statique).
// Admin / auth : Tailwind 4 (@theme). Aucune police ni script tiers (pas de CDN).
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/refonte.css',
                'resources/css/chrome.css',
                'resources/css/footer.css',
                'resources/css/cookies.css',
                'resources/css/site.css',
                'resources/css/forms.css',
                'resources/css/besyp-site.css',
                'resources/js/public.js',
                'resources/css/admin.css',
                'resources/js/admin.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        // Un seul chunk SweetAlert2 chargé à la demande (import dynamique)
        chunkSizeWarningLimit: 200,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
