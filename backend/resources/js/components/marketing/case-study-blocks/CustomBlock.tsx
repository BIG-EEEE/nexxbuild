import { Reveal } from '@/components/marketing/Reveal';

/**
 * The controlled escape hatch (M4 §6) — a plain heading+body block for
 * whatever doesn't fit the other seven types. Deliberately has no further
 * flexibility than that; it is not a rich-text editor.
 */
export function CustomBlock({ content }: { content: Record<string, unknown> }) {
    const heading = typeof content.heading === 'string' ? content.heading : null;
    const body = typeof content.body === 'string' ? content.body : null;

    if (!heading && !body) return null;

    return (
        <Reveal>
            <div className="max-w-2xl">
                {heading && <h3 className="font-display text-2xl font-semibold tracking-tight">{heading}</h3>}
                {body && <p className="mt-4 leading-relaxed text-muted">{body}</p>}
            </div>
        </Reveal>
    );
}
