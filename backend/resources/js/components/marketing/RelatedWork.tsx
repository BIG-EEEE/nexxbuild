import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import { type Project } from '@/types/models';

/**
 * Real project↔service connections (M4's `project_service` relationship,
 * M5 §12 — "a visitor looking at WordPress Development should immediately
 * be able to discover relevant work"). Falls back to an honest "being
 * written up" state only when this specific service genuinely has no
 * linked public project yet — never a fabricated case study to fill space.
 */
export function RelatedWork({ projects }: { projects: Project[] }) {
    if (projects.length === 0) {
        return (
            <div>
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                    Selected work in this service
                </p>
                <p className="mt-3 text-sm leading-relaxed text-muted">
                    Case studies for this service are being written up.{' '}
                    <Link href="/work" className="text-ink underline-offset-4 hover:underline">
                        See recent work
                    </Link>{' '}
                    in the meantime.
                </p>
            </div>
        );
    }

    return (
        <div>
            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                Selected work in this service
            </p>
            <div className="mt-4 flex flex-col gap-3">
                {projects.map((project) => (
                    <Link
                        key={project.slug}
                        href={`/work/${project.slug}`}
                        className="group neu-subtle flex items-center justify-between gap-3 rounded-[12px] px-4 py-3 text-sm transition-colors hover:bg-canvas/60"
                    >
                        <span className="font-medium text-ink">{project.name}</span>
                        <ArrowUpRight
                            size={14}
                            className="shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                        />
                    </Link>
                ))}
            </div>
        </div>
    );
}
