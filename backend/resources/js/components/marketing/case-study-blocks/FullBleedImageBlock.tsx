import { Reveal } from '@/components/marketing/Reveal';

/**
 * Breaks out of the page's normal content column to the full viewport width
 * — a deliberate visual interruption in the story (M4 §15), not something
 * every project needs, which is why it's an opt-in block rather than how
 * every image renders.
 */
export function FullBleedImageBlock({ content }: { content: Record<string, unknown> }) {
    const image = typeof content.image === 'string' ? content.image : null;
    const caption = typeof content.caption === 'string' ? content.caption : null;

    if (!image) return null;

    return (
        <Reveal>
            <div className="relative left-1/2 w-screen -translate-x-1/2">
                <img
                    src={image}
                    alt={caption ?? ''}
                    loading="lazy"
                    className="max-h-[85vh] w-full object-cover"
                />
                {caption && (
                    <p className="mx-auto mt-3 max-w-2xl px-5 text-center text-sm text-dim">{caption}</p>
                )}
            </div>
        </Reveal>
    );
}
