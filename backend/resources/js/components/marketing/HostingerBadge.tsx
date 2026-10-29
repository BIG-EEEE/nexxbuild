import { useTheme } from '@/lib/useTheme';

/**
 * Hostinger's own brand badges come pre-colored for a specific background (the "dark" variant uses
 * light text/logo strokes meant for a dark surface, "light" the reverse) — swapping by the site's own
 * theme keeps it legible in both instead of freezing on whichever one this footer happened to ship in.
 */
export function HostingerBadge({ className = '' }: { className?: string }) {
    const { theme } = useTheme();
    const src = theme === 'light' ? '/images/hostinger/badge-light.svg' : '/images/hostinger/badge-dark.svg';

    return (
        <a
            href="https://www.hostinger.com"
            target="_blank"
            rel="noopener noreferrer"
            aria-label="Hostinger Partner"
            className={`inline-flex w-fit shrink-0 transition-transform hover:scale-[1.03] ${className}`}
        >
            <img src={src} alt="Hostinger Partner" width={160} height={60} className="h-[52px] w-auto" />
        </a>
    );
}
