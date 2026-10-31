import { Reveal } from '@/components/marketing/Reveal';

/**
 * Alternates image side by block position — a deliberate editorial rhythm
 * (M4 §15) rather than every image+text pairing looking identical.
 */
export function ImageTextBlock({ content, index }: { content: Record<string, unknown>; index: number }) {
    const image = typeof content.image === 'string' ? content.image : null;
    const heading = typeof content.heading === 'string' ? content.heading : null;
    const body = typeof content.body === 'string' ? content.body : null;

    if (!image && !heading && !body) return null;

    const reversed = index % 2 === 1;

    return (
        <div
            className={`grid items-center gap-8 sm:grid-cols-2 sm:gap-12 ${reversed ? 'sm:[direction:rtl]' : ''}`}
        >
            {image && (
                <Reveal className="sm:[direction:ltr]">
                    <div className="overflow-hidden rounded-[16px]">
                        <img src={image} alt="" loading="lazy" className="h-full w-full object-cover" />
                    </div>
                </Reveal>
            )}
            <Reveal delay={80} className="sm:[direction:ltr]">
                <div>
                    {heading && (
                        <h3 className="font-display text-2xl font-semibold tracking-tight">{heading}</h3>
                    )}
                    {body && <p className="mt-4 leading-relaxed text-muted">{body}</p>}
                </div>
            </Reveal>
        </div>
    );
}
