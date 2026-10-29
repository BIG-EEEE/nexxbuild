const FACTORS = [
    'Scope',
    'Number of pages',
    'Integrations',
    'Content readiness',
    'Revision cycles',
    'Custom functionality',
    'Third-party services',
];

/**
 * Deliberately no fixed week-count promise (M3 §15/§35) — timelines vary by
 * these real factors, and stating that plainly reads as more mature than a
 * made-up "2-4 weeks" badge every project either beats or misses.
 */
export function TimelineFactors() {
    return (
        <div className="neu rounded-[16px] p-6">
            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                What affects the timeline?
            </p>
            <p className="mt-2 text-sm leading-relaxed text-muted">
                Every project is scoped on its own — timelines depend on the factors below, not a fixed number
                of weeks.
            </p>
            <ul className="mt-4 flex flex-wrap gap-2">
                {FACTORS.map((factor) => (
                    <li
                        key={factor}
                        className="rounded-full border border-divider px-2.5 py-1 text-xs text-dim"
                    >
                        {factor}
                    </li>
                ))}
            </ul>
        </div>
    );
}
