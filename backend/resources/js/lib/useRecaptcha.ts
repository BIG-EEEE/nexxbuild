import { useEffect, useRef, useState } from 'react';

export type RecaptchaConfig = { enabled: boolean; siteKey: string | null; mode: 'v2' | 'v3' };

declare global {
    interface Window {
        grecaptcha?: {
            ready: (cb: () => void) => void;
            execute: (siteKey: string, options: { action: string }) => Promise<string>;
            render: (container: HTMLElement, params: { sitekey: string }) => number;
            getResponse: (widgetId?: number) => string;
        };
    }
}

/**
 * Loads Google's reCAPTCHA script only when actually enabled/configured —
 * an unconfigured install never fetches anything from Google. v3 is
 * invisible (a token is generated on demand right before submit); v2
 * renders the standard checkbox widget into the given container.
 *
 * Shared by the contact form (M13) and the M17 Form Builder's public
 * renderer — one integration point, not one per form.
 */
export function useRecaptcha(
    config: RecaptchaConfig,
    containerRef: React.RefObject<HTMLDivElement | null>,
    action: string = 'submit',
) {
    const widgetId = useRef<number | null>(null);
    const [ready, setReady] = useState(false);

    useEffect(() => {
        if (!config.enabled || !config.siteKey) return;

        const src =
            config.mode === 'v3'
                ? `https://www.google.com/recaptcha/api.js?render=${config.siteKey}`
                : 'https://www.google.com/recaptcha/api.js';

        const script = document.createElement('script');
        script.src = src;
        script.async = true;
        script.defer = true;
        script.onload = () => {
            if (config.mode === 'v2') {
                window.grecaptcha?.ready(() => {
                    if (containerRef.current && widgetId.current === null) {
                        widgetId.current = window.grecaptcha!.render(containerRef.current, {
                            sitekey: config.siteKey!,
                        });
                    }
                    setReady(true);
                });
            } else {
                window.grecaptcha?.ready(() => setReady(true));
            }
        };
        document.head.appendChild(script);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [config.enabled, config.siteKey, config.mode]);

    async function getToken(): Promise<string> {
        if (!config.enabled || !config.siteKey || !ready || !window.grecaptcha) return '';

        if (config.mode === 'v3') {
            return window.grecaptcha.execute(config.siteKey, { action });
        }

        return window.grecaptcha.getResponse(widgetId.current ?? undefined);
    }

    return { getToken };
}
