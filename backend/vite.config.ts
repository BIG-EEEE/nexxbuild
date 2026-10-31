import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    define: {
        // Bundled into the built JS as a plain string literal at build
        // time — used to cache-bust the service-worker registration URL
        // so this host's CDN (which caches static files for up to 7 days
        // regardless of the file's own Cache-Control headers, confirmed
        // by a real incident: an already-installed PWA kept running a
        // worker from before a deploy) always sees a URL it's never
        // cached, on every deploy.
        __SW_VERSION__: JSON.stringify(String(Date.now())),
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('JetBrains Mono', {
                    weights: [400, 500],
                }),
            ],
        }),
        react(),
        tailwindcss(),
    ],
    build: {
        // Pages are already lazy chunks (see app.tsx). Vendor code goes in a
        // few stable, long-cacheable files of its own, so a deploy that only
        // touches app code doesn't make every visitor re-download React.
        // Vite 8 bundles with Rolldown, which uses `codeSplitting` groups
        // rather than Rollup's `manualChunks`.
        rolldownOptions: {
            output: {
                codeSplitting: {
                    groups: [
                        { name: 'react', test: /[/\\]node_modules[/\\](react|react-dom|scheduler)[/\\]/, priority: 40 },
                        { name: 'inertia', test: /[/\\]node_modules[/\\](@inertiajs|es-toolkit|laravel-precognition|axios)[/\\]/, priority: 30 },
                        { name: 'radix', test: /[/\\]node_modules[/\\](@radix-ui|radix-ui)[/\\]/, priority: 10 },
                    ],
                },
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
