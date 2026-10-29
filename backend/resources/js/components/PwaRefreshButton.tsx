import { RefreshCw } from 'lucide-react';
import { useState } from 'react';
import { isStandalone } from '@/lib/pwa';

/**
 * Standalone PWA windows have no browser chrome — no visible reload
 * button — so there's otherwise no way for someone using the installed
 * app to manually refresh. Only ever renders in that installed context;
 * inside a normal browser tab, the browser's own reload button already
 * does this job.
 */
export function PwaRefreshButton() {
    const [standalone] = useState(() => isStandalone());
    const [refreshing, setRefreshing] = useState(false);

    if (!standalone) return null;

    async function refresh() {
        setRefreshing(true);

        if ('serviceWorker' in navigator) {
            const registration = await navigator.serviceWorker.getRegistration();
            await registration?.update();
        }

        window.location.reload();
    }

    return (
        <button
            type="button"
            onClick={() => void refresh()}
            aria-label="Refresh app"
            className="neu fixed bottom-5 left-5 z-40 flex h-11 w-11 items-center justify-center rounded-full text-ink transition-opacity hover:opacity-80 motion-reduce:transition-none sm:bottom-7 sm:left-7"
        >
            <RefreshCw size={17} className={refreshing ? 'animate-spin' : ''} />
        </button>
    );
}
