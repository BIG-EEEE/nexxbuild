import { Reveal } from '@/components/marketing/Reveal';
import { type ProjectTimelineEntry } from '@/types/models';

/**
 * Per-project phase labels, not a forced Discover→Launch template every
 * project must fit (M4 §16, M5 §15) — an admin writes whatever phases
 * actually happened for this project. `date`/`status` are both optional:
 * a real date is shown when known, a phase label alone is fine when it
 * isn't — never a fabricated date.
 */
export function TimelineBlock({ content }: { content: Record<string, unknown> }) {
    const phases = Array.isArray(content.phases) ? (content.phases as ProjectTimelineEntry[]) : [];

    if (phases.length === 0) return null;

    return (
        <ol className="flex flex-col gap-8 sm:grid sm:grid-cols-2 sm:gap-x-10 sm:gap-y-10 lg:grid-cols-3">
            {phases.map((phase, i) => (
                <Reveal key={phase.title} delay={i * 50}>
                    <li className="border-t border-divider pt-5">
                        <div className="flex items-center justify-between gap-2">
                            <span className="font-mono text-xs text-dim">
                                {String(i + 1).padStart(2, '0')}
                            </span>
                            {phase.date && (
                                <span className="font-mono text-[11px] text-dim">{phase.date}</span>
                            )}
                        </div>
                        <p className="mt-2 font-semibold tracking-tight">{phase.title}</p>
                        {phase.description && (
                            <p className="mt-1.5 text-sm leading-relaxed text-muted">{phase.description}</p>
                        )}
                        {phase.status && (
                            <span className="mt-2 inline-block rounded-full border border-divider px-2 py-0.5 text-[11px] text-dim">
                                {phase.status}
                            </span>
                        )}
                    </li>
                </Reveal>
            ))}
        </ol>
    );
}
