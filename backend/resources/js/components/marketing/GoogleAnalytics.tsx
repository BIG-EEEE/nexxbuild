import { usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

type Gtag = (...args: unknown[]) => void;

declare global {
    interface Window {
        dataLayer?: unknown[];
        gtag?: Gtag;
    }
}

/**
 * Mounted only inside PublicLayout — never loads on the portal, client
 * area, installer, or status pages, matching the same boundary every other
 * public-only concern (DemoBanner, Footer) already respects. Renders
 * nothing, and loads no script at all, unless a Super Admin has both
 * enabled GA4 and entered a measurement ID (SiteSetting.ga4_enabled /
 * ga4_measurement_id, shared globally via HandleInertiaRequests).
 */
export function GoogleAnalytics() {
    const page = usePage<{
        siteSettings?: { ga4_enabled?: boolean; ga4_measurement_id?: string | null };
    }>();
    const { ga4_enabled, ga4_measurement_id } = page.props.siteSettings ?? {};
    const loaded = useRef(false);

    useEffect(() => {
        if (!ga4_enabled || !ga4_measurement_id || loaded.current) return;
        loaded.current = true;

        // gtag.js (177 KB) loads only once the page has finished loading and
        // the browser is idle, so it never competes with the page's own
        // scripts and images. Commands issued before then wait in dataLayer
        // and are replayed when it arrives, so no page view is lost.
        const inject = () => {
            const script = document.createElement('script');
            script.async = true;
            script.src = `https://www.googletagmanager.com/gtag/js?id=${ga4_measurement_id}`;
            document.head.appendChild(script);
        };
        const whenIdle = () =>
            'requestIdleCallback' in window
                ? window.requestIdleCallback(inject, { timeout: 4000 })
                : setTimeout(inject, 1500);
        if (document.readyState === 'complete') {
            whenIdle();
        } else {
            window.addEventListener('load', whenIdle, { once: true });
        }

        window.dataLayer = window.dataLayer || [];
        // Google's snippet verbatim: gtag.js expects the `arguments` object
        // itself in dataLayer, not an array copy of it.
        window.gtag = function gtag() {
            // eslint-disable-next-line prefer-rest-params
            window.dataLayer?.push(arguments);
        } as Gtag;
        window.gtag('js', new Date());
        // send_page_view: false — this app is an Inertia SPA, so the
        // initial gtag('config') call would double-count the first
        // pageview alongside the effect below firing on every navigation.
        window.gtag('config', ga4_measurement_id, { send_page_view: false });
    }, [ga4_enabled, ga4_measurement_id]);

    useEffect(() => {
        if (!ga4_enabled || !ga4_measurement_id || !window.gtag) return;

        window.gtag('event', 'page_view', {
            page_path: page.url,
            page_location: window.location.href,
        });
        // Deliberately depends on page.url so this fires again on every
        // Inertia client-side navigation, not just the initial load.
    }, [page.url, ga4_enabled, ga4_measurement_id]);

    return null;
}
