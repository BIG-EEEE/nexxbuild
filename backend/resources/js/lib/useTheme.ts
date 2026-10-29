import { useCallback, useSyncExternalStore } from 'react';

type Theme = 'dark' | 'light';

const STORAGE_KEY = 'nx-admin-theme';
const CHANGE_EVENT = 'nx-admin-theme-change';

function readTheme(): Theme {
    if (typeof document === 'undefined') return 'dark';
    const attr = document.documentElement.getAttribute('data-theme');
    return attr === 'light' ? 'light' : 'dark';
}

function subscribe(callback: () => void) {
    window.addEventListener(CHANGE_EVENT, callback);
    return () => window.removeEventListener(CHANGE_EVENT, callback);
}

function applyTheme(theme: Theme) {
    document.documentElement.setAttribute('data-theme', theme);
    try {
        localStorage.setItem(STORAGE_KEY, theme);
    } catch {
        // localStorage unavailable (privacy mode) — theme still applies for this load
    }
    window.dispatchEvent(new Event(CHANGE_EVENT));
}

/**
 * Every call site shares one source of truth (the `data-theme` attribute on <html>, which the
 * anti-flash script in app.blade.php already sets before paint) via useSyncExternalStore, so toggling
 * from the nav button updates every other consumer (e.g. the Hostinger badge) in the same render pass
 * instead of each holding its own disconnected copy of the theme.
 */
export function useTheme() {
    const theme = useSyncExternalStore(subscribe, readTheme, () => 'dark');

    const toggleTheme = useCallback(() => {
        applyTheme(readTheme() === 'dark' ? 'light' : 'dark');
    }, []);

    return { theme, toggleTheme };
}
