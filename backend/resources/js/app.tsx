import '../css/app.css';

import { createInertiaApp, type ResolvedComponent } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { BackToTop } from '@/components/BackToTop';
import { PwaRefreshButton } from '@/components/PwaRefreshButton';
import { registerServiceWorker } from '@/lib/pwa';

registerServiceWorker();

const appName = import.meta.env.VITE_APP_NAME || 'NexxBuild';

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    // No `eager: true` — each page is its own chunk, fetched on navigation.
    // The M1/M2 version of this glob used eager mode, which silently
    // bundled every page (including the whole Portal tree) into one file;
    // found while investigating the motion-library bundle size increase.
    //
    // The `as Promise<ResolvedComponent>` below is a real upstream type
    // gap, not a logic error: resolvePageComponent resolves to the raw
    // dynamic-import shape `{ default: Component }` (verified in its
    // source — it never unwraps `.default` itself), which is exactly what
    // Inertia's own docs show for this exact helper+glob combination and
    // which Inertia's runtime handles correctly. @inertiajs/react's
    // `resolve` type only declares the *synchronous* `{ default }` shape
    // as valid, not a Promise of it — an omission, since every other
    // resolve pattern in their docs is async.
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.tsx`,
            import.meta.glob<{ default: ResolvedComponent }>('./Pages/**/*.tsx'),
        ) as unknown as Promise<ResolvedComponent>,
    setup({ el, App, props }) {
        createRoot(el).render(
            <>
                <App {...props} />
                <BackToTop />
                <PwaRefreshButton />
            </>,
        );
    },
});
