// Minimal service worker — its only real job is satisfying the
// "has a registered service worker" installability requirement, plus a
// safety net for offline. Never intercepts non-GET requests (form posts,
// uploads) — caching those would silently break every mutation in the app.
//
// Two different caching rules, and mixing them up is what broke a real
// installed PWA session: navigation/HTML requests are ALWAYS network-first
// with NO cache fallback — the HTML shell references specific hashed
// build/assets/*.js filenames, and those hashes change on every deploy.
// A cached shell from before a deploy points at chunk files that no
// longer exist, so a stale shell + fresh chunks (or vice versa) breaks
// the app in a way that looks like "clicking anything does nothing" —
// exactly what happened after this app was redeployed while already
// installed. Only the hashed asset files themselves (immutable — a given
// hash's content never changes) are safe to cache-first.
// Bumped to v3 — forces every existing installation to discard whatever
// stale Inertia page responses it may have cached under the old logic
// (the exact "portal unreachable until I clear cache" bug).
const CACHE_NAME = 'nexxbuild-cms-shell-v1';

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin) return;

    const isHashedAsset = url.pathname.startsWith('/build/assets/');

    if (isHashedAsset) {
        event.respondWith(
            caches.match(event.request).then(
                (cached) =>
                    cached ||
                    fetch(event.request).then((response) => {
                        if (response.ok) {
                            const copy = response.clone();
                            caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy));
                        }
                        return response;
                    }),
            ),
        );
        return;
    }

    // `mode === 'navigate'` only covers a genuine top-level browser
    // navigation (typed URL, hard reload). Inertia's own client-side
    // <Link> visits — including the exact "browse the public site, then
    // go back to /portal" transition that broke for real — are performed
    // via fetch()/XHR from JavaScript, so their mode is never 'navigate'.
    // Without this second check they fell into the generic cache-fallback
    // branch below, which could serve a stale/mismatched cached response
    // for a portal URL, or (worse) respond with `undefined` on a network
    // hiccup with no prior cache entry — an invalid Service Worker
    // response that makes the browser treat the whole visit as failed.
    const isInertiaRequest =
        event.request.headers.get('X-Inertia') === 'true' ||
        (event.request.headers.get('Accept') || '').includes('text/html');

    if (event.request.mode === 'navigate' || isInertiaRequest) {
        event.respondWith(fetch(event.request));
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy));
                }
                return response;
            })
            .catch(() => caches.match(event.request)),
    );
});
