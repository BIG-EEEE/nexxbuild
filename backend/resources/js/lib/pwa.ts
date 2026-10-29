declare const __SW_VERSION__: string;

/** Registers the service worker once, best-effort — a failure here (unsupported browser, blocked by an extension) should never break the app. */
export function registerServiceWorker(): void {
    if (!('serviceWorker' in navigator)) return;

    window.addEventListener('load', () => {
        // The query string busts this host's CDN cache on every deploy —
        // see vite.config.ts for why. It doesn't change the registration
        // scope (that's derived from the path, not the query string).
        navigator.serviceWorker
            .register(`/sw.js?v=${__SW_VERSION__}`, { updateViaCache: 'none' })
            .catch(() => {});
    });
}

/**
 * True only when the app is running as an installed PWA (added to home
 * screen / installed as a desktop app) — never in a regular browser tab.
 * `display-mode: standalone` covers Android/desktop Chrome and Edge;
 * `navigator.standalone` is Safari's older, iOS-only equivalent.
 */
export function isStandalone(): boolean {
    if (typeof window === 'undefined') return false;

    const nav = navigator as Navigator & { standalone?: boolean };

    return window.matchMedia('(display-mode: standalone)').matches || nav.standalone === true;
}
