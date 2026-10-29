import { technologyIconPath } from '@/lib/technologyIcons';
import { type Technology } from '@/types/models';

export function TechnologyBadge({ technology }: { technology: Technology }) {
    const path = technologyIconPath(technology.icon);

    return (
        <span className="neu-subtle inline-flex items-center gap-2 rounded-full bg-canvas py-1.5 pl-2 pr-3.5 text-sm text-ink">
            <span className="flex h-5 w-5 items-center justify-center text-dim" aria-hidden="true">
                {path ? (
                    <svg viewBox="0 0 24 24" fill="currentColor" className="h-3.5 w-3.5">
                        <path d={path} />
                    </svg>
                ) : (
                    <span className="font-mono text-[9px] font-semibold">
                        {technology.name.slice(0, 2).toUpperCase()}
                    </span>
                )}
            </span>
            {technology.name}
        </span>
    );
}
