import { type CSSProperties } from 'react';
import { type MarqueeImage } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
/**
 * Two rows, opposite directions, each row's own image set duplicated once
 * so the CSS loop (translateX 0 → -50%) never shows a seam. Row split is
 * even/odd rather than a fixed count so it stays balanced as images are
 * added/removed from the admin.
 */
function MarqueeRow({
    images,
    reverse,
    duration,
}: {
    images: MarqueeImage[];
    reverse: boolean;
    duration: number;
}) {
    const track = [...images, ...images];

    return (
        <div className="mq-fade overflow-hidden">
            <div
                className={`marquee-track flex w-max items-center gap-6 ${reverse ? 'marquee-track-reverse' : ''}`}
                style={{ '--marquee-duration': `${duration}s` } as CSSProperties}
            >
                {track.map((image, i) => (
                    <div
                        key={`${image.id}-${i}`}
                        className="h-40 shrink-0 overflow-hidden rounded-[16px] border border-divider sm:h-56"
                    >
                        <ResponsiveImage
                            sizes="(min-width: 640px) 224px, 160px"
                            src={image.path}
                            alt={image.alt_text ?? ''}
                            loading="lazy"
                            className="h-full w-auto object-cover"
                        />
                    </div>
                ))}
            </div>
        </div>
    );
}

export function Marquee({ images }: { images: MarqueeImage[] }) {
    if (images.length === 0) return null;

    const rowOne = images.filter((_, i) => i % 2 === 0);
    const rowTwo = images.filter((_, i) => i % 2 === 1);

    return (
        <section className="border-t border-divider py-14 sm:py-20">
            <div className="flex flex-col gap-6">
                <MarqueeRow images={rowOne.length > 0 ? rowOne : images} reverse={false} duration={36} />
                {rowTwo.length > 0 && <MarqueeRow images={rowTwo} reverse duration={30} />}
            </div>
        </section>
    );
}
