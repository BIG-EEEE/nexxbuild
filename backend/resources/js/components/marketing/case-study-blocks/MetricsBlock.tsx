import { Reveal } from '@/components/marketing/Reveal';
import { type ProjectMetric } from '@/types/models';

/**
 * Only ever renders what the admin actually entered — no fallback
 * placeholder numbers, and never a fake percentage (M4 §17, M5 §16/§42).
 * `context` is optional supporting language for a qualitative metric
 * ("Faster publishing workflow" doesn't need a number to still be real
 * evidence); `source` exists so a number can be attributed rather than
 * asserted ("Lighthouse", "Self-reported by client") instead of implying
 * false precision.
 */
export function MetricsBlock({ content }: { content: Record<string, unknown> }) {
    const items = Array.isArray(content.items) ? (content.items as ProjectMetric[]) : [];

    if (items.length === 0) return null;

    return (
        <div className={`grid gap-8 ${items.length > 2 ? 'sm:grid-cols-3' : 'sm:grid-cols-2'}`}>
            {items.map((item, i) => (
                <Reveal key={item.label} delay={i * 60}>
                    <p className="font-display text-3xl font-semibold tracking-tight text-accent sm:text-4xl">
                        {item.metric}
                    </p>
                    <p className="mt-2 text-sm text-muted">{item.label}</p>
                    {item.context && <p className="mt-1 text-sm text-dim">{item.context}</p>}
                    {item.source && (
                        <p className="mt-2 font-mono text-[11px] uppercase tracking-wider text-dim">
                            {item.source}
                        </p>
                    )}
                </Reveal>
            ))}
        </div>
    );
}
