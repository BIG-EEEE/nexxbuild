import { usePage } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';

/**
 * The only visual sign a visitor sees that this is the public showcase,
 * not a real customer's install (M17.2 §13) — deliberately a single slim
 * strip, not a banner that makes the product look unfinished. Reads the
 * `demoMode` flag HandleInertiaRequests shares on every page; renders
 * nothing at all (not even an empty node) once DEMO_MODE is off.
 */
export function DemoBanner() {
    const demoMode = usePage<{ demoMode?: boolean }>().props.demoMode;

    if (!demoMode) return null;

    return (
        <div className="flex items-center justify-center gap-1.5 bg-accent/10 px-3 py-1.5 text-center text-[11px] font-medium text-accent print:hidden">
            <Sparkles size={11} className="shrink-0" />
            <span className="min-w-0">
                You&apos;re exploring the live KMD Agency demo — every action here is safe to try.
            </span>
        </div>
    );
}
