import { Reveal } from '@/components/marketing/Reveal';

export function GalleryBlock({ content }: { content: Record<string, unknown> }) {
    const images = Array.isArray(content.images) ? (content.images as string[]) : [];

    if (images.length === 0) return null;

    return (
        <div className={`grid gap-4 ${images.length > 1 ? 'sm:grid-cols-2' : ''}`}>
            {images.map((src, i) => (
                <Reveal key={src} delay={i * 60}>
                    <div className="overflow-hidden rounded-[16px]">
                        <img src={src} alt="" loading="lazy" className="h-full w-full object-cover" />
                    </div>
                </Reveal>
            ))}
        </div>
    );
}
