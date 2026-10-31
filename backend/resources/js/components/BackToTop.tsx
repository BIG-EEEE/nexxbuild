import { ArrowUp } from 'lucide-react';
import { useEffect, useState } from 'react';

/**
 * Mounted once, globally (app.tsx) — appears above a scroll threshold on
 * every page, public site and portal alike, rather than being wired into
 * each layout separately.
 */
export function BackToTop() {
    const [visible, setVisible] = useState(false);

    useEffect(() => {
        function onScroll() {
            setVisible(window.scrollY > 480);
        }

        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        return () => window.removeEventListener('scroll', onScroll);
    }, []);

    if (!visible) return null;

    return (
        <button
            type="button"
            onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}
            aria-label="Back to top"
            className="neu fixed bottom-5 right-5 z-40 flex h-11 w-11 items-center justify-center rounded-full text-ink transition-opacity hover:opacity-80 motion-reduce:transition-none sm:bottom-7 sm:right-7"
        >
            <ArrowUp size={18} />
        </button>
    );
}
