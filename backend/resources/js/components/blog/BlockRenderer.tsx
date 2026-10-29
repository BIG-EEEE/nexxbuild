import { Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    CheckCircle2,
    Info,
    Lightbulb,
    OctagonAlert,
    SquareCheck,
} from 'lucide-react';
import { type ComponentType, useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Icon } from '@/components/icons/Icon';
import { Reveal } from '@/components/marketing/Reveal';
import {
    type Block,
    type ButtonData,
    type CalloutData,
    type CardGridData,
    type CarouselData,
    type ColumnsData,
    type CtaData,
    type EmbedData,
    type FaqData,
    type GalleryData,
    type HeadingData,
    type HeroData,
    type ImageData,
    type ImageTextData,
    type ListData,
    type LogoCloudData,
    type ParagraphData,
    type QuoteData,
    type RelatedProductsData,
    type RelatedProjectsData,
    type RelatedServicesData,
    type StatsData,
    type TableData,
    type TabsData as TabsBlockData,
    type TestimonialsData,
    type TimelineData,
    type VideoData,
    type FormBlockData,
} from '@/types/blocks';
import { PublicForm } from '@/components/forms/PublicForm';

/**
 * The single renderer tree the public article page AND the admin editor's
 * live-preview pane both consume (M13.1 §19/§29 — one rendering system,
 * not two). Content here has already passed BlockSanitizer server-side;
 * this file only decides how a *valid* block looks, never re-validates it.
 * An unrecognised type is simply skipped — the same "fail gracefully"
 * posture the backend sanitizer already applies.
 */

function Paragraph({ data }: { data: ParagraphData }) {
    return <p dangerouslySetInnerHTML={{ __html: data.html }} />;
}

function headingSlug(text: string): string {
    return text
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function Heading({ data }: { data: HeadingData }) {
    const Tag = `h${data.level}` as 'h2' | 'h3' | 'h4';
    // Anchor only H2s — that's the level TableOfContents links to, and the
    // only one meant to represent a real section break in the article.
    return (
        <Tag
            id={data.level === 2 ? headingSlug(data.text) : undefined}
            className={data.level === 2 ? 'scroll-mt-24' : undefined}
        >
            {data.text}
        </Tag>
    );
}

function ImageBlock({ data }: { data: ImageData }) {
    return (
        <figure className="not-prose">
            <img src={data.src} alt={data.alt} loading="lazy" className="w-full rounded-[16px]" />
            {(data.caption || data.credit) && (
                <figcaption className="mt-2.5 flex items-baseline justify-between gap-3 text-xs text-dim">
                    {data.caption && <span>{data.caption}</span>}
                    {data.credit && <span className="ml-auto shrink-0">{data.credit}</span>}
                </figcaption>
            )}
        </figure>
    );
}

function Gallery({ data }: { data: GalleryData }) {
    return (
        <div className="not-prose grid grid-cols-2 gap-3 sm:grid-cols-3">
            {data.images.map((img, i) => (
                <figure key={i}>
                    <img
                        src={img.src}
                        alt={img.alt}
                        loading="lazy"
                        className="aspect-square w-full rounded-[12px] object-cover"
                    />
                    {img.caption && (
                        <figcaption className="mt-1.5 text-xs text-dim">{img.caption}</figcaption>
                    )}
                </figure>
            ))}
        </div>
    );
}

function embedSrc(provider: string, url: string): string | null {
    if (provider === 'youtube') {
        const id = url.match(/(?:youtu\.be\/|v=|embed\/)([\w-]{6,})/)?.[1];
        return id ? `https://www.youtube-nocookie.com/embed/${id}` : null;
    }
    if (provider === 'vimeo') {
        const id = url.match(/vimeo\.com\/(?:video\/)?(\d+)/)?.[1];
        return id ? `https://player.vimeo.com/video/${id}` : null;
    }
    return null;
}

function EmbedFrame({ provider, url, title }: { provider: string; url: string; title: string }) {
    const src = embedSrc(provider, url);

    if (!src) return null;

    return (
        <div className="not-prose aspect-video w-full overflow-hidden rounded-[16px] bg-surface">
            <iframe
                src={src}
                title={title}
                loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowFullScreen
                className="h-full w-full"
            />
        </div>
    );
}

function Video({ data }: { data: VideoData }) {
    return (
        <div className="not-prose">
            <EmbedFrame provider={data.provider} url={data.url} title={data.caption ?? 'Embedded video'} />
            {data.caption && <p className="mt-2.5 text-center text-xs text-dim">{data.caption}</p>}
        </div>
    );
}

function EmbedBlock({ data }: { data: EmbedData }) {
    return <EmbedFrame provider={data.provider} url={data.url} title="Embedded content" />;
}

function Quote({ data }: { data: QuoteData }) {
    return (
        <blockquote>
            <p>{data.text}</p>
            {(data.attribution || data.source) && (
                <footer className="mt-2 text-sm not-italic text-dim">
                    {data.attribution}
                    {data.attribution && data.source && ', '}
                    {data.source}
                </footer>
            )}
        </blockquote>
    );
}

const CALLOUT_STYLES: Record<
    CalloutData['variant'],
    { icon: ComponentType<{ size?: number; className?: string }>; classes: string; iconClasses: string }
> = {
    info: {
        icon: Info,
        classes: 'border-sky-500/25 bg-sky-500/[0.06]',
        iconClasses: 'text-sky-600 dark:text-sky-400',
    },
    tip: {
        icon: Lightbulb,
        classes: 'border-amber-500/25 bg-amber-500/[0.06]',
        iconClasses: 'text-amber-600 dark:text-amber-400',
    },
    warning: {
        icon: AlertTriangle,
        classes: 'border-orange-500/25 bg-orange-500/[0.06]',
        iconClasses: 'text-orange-600 dark:text-orange-400',
    },
    success: {
        icon: CheckCircle2,
        classes: 'border-emerald-500/25 bg-emerald-500/[0.06]',
        iconClasses: 'text-emerald-600 dark:text-emerald-400',
    },
    important: {
        icon: OctagonAlert,
        classes: 'border-red-500/25 bg-red-500/[0.06]',
        iconClasses: 'text-red-600 dark:text-red-400',
    },
};

function Callout({ data }: { data: CalloutData }) {
    const { icon: Icon, classes, iconClasses } = CALLOUT_STYLES[data.variant];

    return (
        <div className={`not-prose flex gap-3 rounded-[14px] border p-5 ${classes}`}>
            <Icon size={18} className={`mt-0.5 shrink-0 ${iconClasses}`} />
            <div
                className="text-[0.95em] leading-relaxed text-ink [&_a]:text-accent [&_a]:underline-offset-2 [&_a:hover]:underline"
                dangerouslySetInnerHTML={{ __html: data.html }}
            />
        </div>
    );
}

function Divider() {
    return <hr />;
}

function ListBlock({ data }: { data: ListData }) {
    if (data.style === 'checklist') {
        return (
            <ul className="not-prose max-w-[68ch] list-none space-y-2 pl-0">
                {data.items.map((item, i) => (
                    <li key={i} className="flex items-start gap-2.5">
                        <SquareCheck size={18} className="mt-0.5 shrink-0 text-accent" />
                        <span>{item}</span>
                    </li>
                ))}
            </ul>
        );
    }

    const Tag = data.style === 'numbered' ? 'ol' : 'ul';

    return (
        <Tag>
            {data.items.map((item, i) => (
                <li key={i}>{item}</li>
            ))}
        </Tag>
    );
}

function TableBlock({ data }: { data: TableData }) {
    return (
        <div className="not-prose overflow-x-auto rounded-[12px] border border-divider">
            <table>
                {data.headers.length > 0 && (
                    <thead>
                        <tr>
                            {data.headers.map((h, i) => (
                                <th key={i}>{h}</th>
                            ))}
                        </tr>
                    </thead>
                )}
                <tbody>
                    {data.rows.map((row, i) => (
                        <tr key={i}>
                            {row.map((cell, j) => (
                                <td key={j}>{cell}</td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function ButtonBlock({ data }: { data: ButtonData }) {
    const isInternal = data.url.startsWith('/') || data.url.startsWith('#');

    return (
        <div className="not-prose">
            <Button asChild variant={data.variant}>
                {isInternal ? (
                    <Link href={data.url} target={data.newTab ? '_blank' : undefined}>
                        {data.label}
                    </Link>
                ) : (
                    <a href={data.url} target={data.newTab ? '_blank' : undefined} rel="noopener noreferrer">
                        {data.label}
                    </a>
                )}
            </Button>
        </div>
    );
}

function ImageText({ data }: { data: ImageTextData }) {
    const reversed = data.imagePosition === 'right';

    return (
        <div className={`not-prose grid gap-6 sm:grid-cols-2 sm:items-center ${reversed ? '' : ''}`}>
            {data.image && (
                <div className={reversed ? 'sm:order-2' : ''}>
                    <img
                        src={data.image}
                        alt={data.imageAlt}
                        loading="lazy"
                        className="w-full rounded-[16px]"
                    />
                </div>
            )}
            <div className={reversed ? 'sm:order-1' : ''}>
                {data.heading && (
                    <h3 className="!mt-0 font-display text-xl font-semibold tracking-tight">
                        {data.heading}
                    </h3>
                )}
                <div
                    className="mt-3 text-[0.95em] leading-relaxed"
                    dangerouslySetInnerHTML={{ __html: data.html }}
                />
                {data.ctaLabel && data.ctaUrl && (
                    <Link
                        href={data.ctaUrl}
                        className="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-accent hover:underline"
                    >
                        {data.ctaLabel}
                    </Link>
                )}
            </div>
        </div>
    );
}

function Columns({ data }: { data: ColumnsData }) {
    return (
        <div className="not-prose grid grid-cols-1 gap-8 sm:grid-cols-2">
            {[data.left, data.right].map((col, i) => (
                <div key={i}>
                    {col.heading && (
                        <h3 className="!mt-0 font-display text-lg font-semibold tracking-tight">
                            {col.heading}
                        </h3>
                    )}
                    <div
                        className="mt-2.5 text-[0.95em] leading-relaxed"
                        dangerouslySetInnerHTML={{ __html: col.html }}
                    />
                </div>
            ))}
        </div>
    );
}

function FaqBlock({ data }: { data: FaqData }) {
    return (
        <div className="not-prose divide-y divide-divider border-t border-divider">
            {data.items.map((item, i) => (
                <details key={i} className="group py-4">
                    <summary className="flex cursor-pointer list-none items-center justify-between gap-4 font-display text-base font-semibold tracking-tight text-ink marker:content-none [&::-webkit-details-marker]:hidden">
                        {item.question}
                        <span
                            aria-hidden="true"
                            className="shrink-0 text-lg leading-none text-dim transition-transform duration-300 group-open:rotate-45"
                        >
                            +
                        </span>
                    </summary>
                    <p className="mt-2.5 text-sm leading-relaxed text-muted">{item.answer}</p>
                </details>
            ))}
        </div>
    );
}

function RelatedCards({
    eyebrow,
    items,
}: {
    eyebrow: string;
    items: { href: string; name: string; blurb: string | null; image: string | null }[];
}) {
    if (items.length === 0) return null;

    return (
        <div className="not-prose">
            <p className="text-xs font-semibold uppercase tracking-wider text-dim">{eyebrow}</p>
            <div className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                {items.map((item) => (
                    <Link
                        key={item.href}
                        href={item.href}
                        className="neu-subtle group flex items-center gap-3 rounded-[14px] p-3 transition-colors hover:bg-canvas/60"
                    >
                        {item.image ? (
                            <img
                                src={item.image}
                                alt=""
                                className="h-14 w-14 shrink-0 rounded-[10px] object-cover"
                                loading="lazy"
                            />
                        ) : (
                            <div className="h-14 w-14 shrink-0 rounded-[10px] bg-gradient-to-br from-surface to-canvas" />
                        )}
                        <div className="min-w-0">
                            <p className="font-medium text-ink group-hover:underline">{item.name}</p>
                            {item.blurb && <p className="truncate text-xs text-dim">{item.blurb}</p>}
                        </div>
                    </Link>
                ))}
            </div>
        </div>
    );
}

function RelatedServices({ data }: { data: RelatedServicesData }) {
    return (
        <RelatedCards
            eyebrow="Related services"
            items={(data.services ?? []).map((s) => ({
                href: `/services/${s.slug}`,
                name: s.name,
                blurb: s.tagline,
                image: null,
            }))}
        />
    );
}

function RelatedProjects({ data }: { data: RelatedProjectsData }) {
    return (
        <RelatedCards
            eyebrow="Related work"
            items={(data.projects ?? []).map((p) => ({
                href: `/work/${p.slug}`,
                name: p.name,
                blurb: p.summary,
                image: p.featured_image,
            }))}
        />
    );
}

function RelatedProducts({ data }: { data: RelatedProductsData }) {
    return (
        <RelatedCards
            eyebrow="Related products"
            items={(data.products ?? []).map((p) => ({
                href: `/shop/${p.slug}`,
                name: p.name,
                blurb: p.short_description,
                image: p.featured_image,
            }))}
        />
    );
}

function isInternalUrl(url: string): boolean {
    return url.startsWith('/') || url.startsWith('#');
}

function CtaButton({
    label,
    url,
    variant = 'primary',
}: {
    label: string;
    url: string;
    variant?: 'primary' | 'secondary';
}) {
    return (
        <Button asChild variant={variant}>
            {isInternalUrl(url) ? (
                <Link href={url}>{label}</Link>
            ) : (
                <a href={url} target="_blank" rel="noopener noreferrer">
                    {label}
                </a>
            )}
        </Button>
    );
}

function Hero({ data }: { data: HeroData }) {
    const hasImage = Boolean(data.image);

    return (
        <div
            className={`not-prose grid grid-cols-1 items-center gap-10 py-4 ${hasImage ? 'lg:grid-cols-2 lg:gap-16' : ''}`}
        >
            <Reveal>
                <div className={hasImage ? '' : 'mx-auto max-w-2xl text-center'}>
                    {data.eyebrow && (
                        <p className="text-xs font-semibold uppercase tracking-wider text-accent">
                            {data.eyebrow}
                        </p>
                    )}
                    <h2 className="mt-3 text-balance font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        {data.headline}
                    </h2>
                    {data.subheading && (
                        <p className="mt-5 text-pretty text-lg leading-relaxed text-muted">
                            {data.subheading}
                        </p>
                    )}
                    {(data.primaryUrl || data.secondaryUrl) && (
                        <div className={`mt-8 flex flex-wrap gap-3 ${hasImage ? '' : 'justify-center'}`}>
                            {data.primaryUrl && data.primaryLabel && (
                                <CtaButton label={data.primaryLabel} url={data.primaryUrl} />
                            )}
                            {data.secondaryUrl && data.secondaryLabel && (
                                <CtaButton
                                    label={data.secondaryLabel}
                                    url={data.secondaryUrl}
                                    variant="secondary"
                                />
                            )}
                        </div>
                    )}
                </div>
            </Reveal>
            {hasImage && (
                <Reveal delay={100}>
                    <img
                        src={data.image ?? undefined}
                        alt={data.imageAlt}
                        loading="lazy"
                        className="aspect-[4/3] w-full rounded-[20px] object-cover"
                    />
                </Reveal>
            )}
        </div>
    );
}

function Cta({ data }: { data: CtaData }) {
    return (
        <Reveal>
            <div className="not-prose neu flex flex-col items-center gap-5 rounded-[20px] p-10 text-center sm:p-14">
                <h2 className="text-balance font-display text-2xl font-semibold tracking-tight sm:text-3xl">
                    {data.heading}
                </h2>
                {data.html && (
                    <div
                        className="max-w-xl text-pretty leading-relaxed text-muted"
                        dangerouslySetInnerHTML={{ __html: data.html }}
                    />
                )}
                {data.buttonUrl && data.buttonLabel && (
                    <CtaButton label={data.buttonLabel} url={data.buttonUrl} />
                )}
            </div>
        </Reveal>
    );
}

function Stats({ data }: { data: StatsData }) {
    return (
        <div className="not-prose grid grid-cols-2 divide-x divide-y divide-divider overflow-hidden rounded-[16px] border border-divider sm:grid-cols-4 sm:divide-y-0">
            {data.items.map((item, i) => (
                <Reveal key={i} delay={i * 60}>
                    <div className="flex flex-col items-center gap-1.5 p-6 text-center sm:p-8">
                        <p className="font-display text-3xl font-semibold tabular-nums tracking-tight sm:text-4xl">
                            {item.value}
                        </p>
                        <p className="text-sm text-muted">{item.label}</p>
                    </div>
                </Reveal>
            ))}
        </div>
    );
}

function LogoCloud({ data }: { data: LogoCloudData }) {
    return (
        <Reveal>
            <div className="not-prose flex flex-wrap items-center justify-center gap-x-12 gap-y-8">
                {data.items.map((item, i) => {
                    const img = (
                        <img
                            src={item.image}
                            alt={item.alt}
                            loading="lazy"
                            className="h-7 w-auto object-contain opacity-50 grayscale transition-[opacity,filter] duration-300 hover:opacity-100 hover:grayscale-0 sm:h-8"
                        />
                    );
                    return item.url ? (
                        <a key={i} href={item.url} target="_blank" rel="noopener noreferrer">
                            {img}
                        </a>
                    ) : (
                        <span key={i}>{img}</span>
                    );
                })}
            </div>
        </Reveal>
    );
}

const CARD_GRID_COLS: Record<CardGridData['columns'], string> = {
    2: 'sm:grid-cols-2',
    3: 'sm:grid-cols-2 lg:grid-cols-3',
    4: 'sm:grid-cols-2 lg:grid-cols-4',
};

function CardGrid({ data }: { data: CardGridData }) {
    return (
        <div className={`not-prose grid grid-cols-1 gap-5 ${CARD_GRID_COLS[data.columns]}`}>
            {data.items.map((item, i) => {
                const inner = (
                    <>
                        {item.icon && (
                            <div className="flex h-11 w-11 items-center justify-center rounded-[12px] bg-accent/10 text-accent">
                                <Icon name={item.icon} size={20} />
                            </div>
                        )}
                        <h3 className="mt-4 font-display text-lg font-semibold tracking-tight text-ink">
                            {item.heading}
                        </h3>
                        {item.text && <p className="mt-2 text-sm leading-relaxed text-muted">{item.text}</p>}
                        {item.url && item.label && (
                            <span className="mt-4 inline-flex items-center gap-1 text-sm font-medium text-accent">
                                {item.label}
                                <ArrowUpRight
                                    size={14}
                                    className="transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                />
                            </span>
                        )}
                    </>
                );

                const className =
                    'neu group flex h-full flex-col rounded-[16px] p-6 transition-[transform,border-color] duration-200 hover:-translate-y-0.5 hover:border-accent/30';

                return (
                    <Reveal key={i} delay={i * 60} className="h-full">
                        {item.url ? (
                            isInternalUrl(item.url) ? (
                                <Link href={item.url} className={className}>
                                    {inner}
                                </Link>
                            ) : (
                                <a
                                    href={item.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className={className}
                                >
                                    {inner}
                                </a>
                            )
                        ) : (
                            <div className={className}>{inner}</div>
                        )}
                    </Reveal>
                );
            })}
        </div>
    );
}

function Carousel({ data }: { data: CarouselData }) {
    const trackRef = useRef<HTMLDivElement>(null);
    const [active, setActive] = useState(0);

    useEffect(() => {
        const track = trackRef.current;
        if (!track) return;

        const slides = Array.from(track.children) as HTMLElement[];
        const observer = new IntersectionObserver(
            (entries) => {
                const visible = entries.find((e) => e.isIntersecting);
                if (visible) setActive(slides.indexOf(visible.target as HTMLElement));
            },
            { root: track, threshold: 0.6 },
        );
        slides.forEach((s) => observer.observe(s));
        return () => observer.disconnect();
    }, [data.items.length]);

    function scrollToIndex(i: number) {
        const track = trackRef.current;
        if (!track) return;
        const slide = track.children[i] as HTMLElement | undefined;
        slide?.scrollIntoView({ behavior: 'smooth', inline: 'start', block: 'nearest' });
    }

    if (data.items.length === 0) return null;

    return (
        <div className="not-prose">
            <div className="relative">
                <div
                    ref={trackRef}
                    className="scrollbar-hide flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-smooth"
                >
                    {data.items.map((item, i) => (
                        <figure key={i} className="w-full shrink-0 snap-start overflow-hidden rounded-[16px]">
                            <img
                                src={item.image}
                                alt={item.alt}
                                loading="lazy"
                                className="aspect-[16/9] w-full object-cover"
                            />
                            {(item.heading || item.text) && (
                                <figcaption className="mt-3">
                                    {item.heading && (
                                        <p className="font-display text-base font-semibold tracking-tight">
                                            {item.heading}
                                        </p>
                                    )}
                                    {item.text && <p className="mt-1 text-sm text-muted">{item.text}</p>}
                                </figcaption>
                            )}
                        </figure>
                    ))}
                </div>
                {data.items.length > 1 && (
                    <div className="mt-4 flex items-center justify-between">
                        <div className="flex gap-1.5">
                            {data.items.map((_, i) => (
                                <button
                                    key={i}
                                    type="button"
                                    onClick={() => scrollToIndex(i)}
                                    aria-label={`Go to slide ${i + 1}`}
                                    className={`h-1.5 rounded-full transition-[width,background-color] duration-300 ${
                                        i === active ? 'w-6 bg-accent' : 'w-1.5 bg-divider'
                                    }`}
                                />
                            ))}
                        </div>
                        <div className="flex gap-2">
                            <button
                                type="button"
                                onClick={() => scrollToIndex(Math.max(0, active - 1))}
                                disabled={active === 0}
                                aria-label="Previous slide"
                                className="flex h-9 w-9 items-center justify-center rounded-full border border-divider text-dim transition-colors hover:text-ink disabled:opacity-30"
                            >
                                <ArrowLeft size={15} />
                            </button>
                            <button
                                type="button"
                                onClick={() => scrollToIndex(Math.min(data.items.length - 1, active + 1))}
                                disabled={active === data.items.length - 1}
                                aria-label="Next slide"
                                className="flex h-9 w-9 items-center justify-center rounded-full border border-divider text-dim transition-colors hover:text-ink disabled:opacity-30"
                            >
                                <ArrowRight size={15} />
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}

function TabsBlock({ data }: { data: TabsBlockData }) {
    if (data.items.length === 0) return null;

    return (
        <div className="not-prose">
            <Tabs defaultValue="0">
                <TabsList>
                    {data.items.map((item, i) => (
                        <TabsTrigger key={i} value={String(i)}>
                            {item.label}
                        </TabsTrigger>
                    ))}
                </TabsList>
                {data.items.map((item, i) => (
                    <TabsContent key={i} value={String(i)}>
                        {item.heading && (
                            <h3 className="font-display text-lg font-semibold tracking-tight">
                                {item.heading}
                            </h3>
                        )}
                        <div
                            className={`text-[0.95em] leading-relaxed ${item.heading ? 'mt-2.5' : ''}`}
                            dangerouslySetInnerHTML={{ __html: item.html }}
                        />
                    </TabsContent>
                ))}
            </Tabs>
        </div>
    );
}

function Timeline({ data }: { data: TimelineData }) {
    return (
        <div className="not-prose">
            {data.items.map((item, i) => (
                <Reveal key={i} delay={i * 60}>
                    <div className="relative flex gap-5 pb-8 last:pb-0">
                        <div className="flex flex-col items-center">
                            <span className="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-accent" />
                            {i < data.items.length - 1 && <span className="mt-1.5 w-px flex-1 bg-divider" />}
                        </div>
                        <div className="pb-2">
                            {item.date && (
                                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    {item.date}
                                </p>
                            )}
                            <p className="mt-1 font-display text-base font-semibold tracking-tight">
                                {item.title}
                            </p>
                            {item.text && (
                                <p className="mt-1.5 text-sm leading-relaxed text-muted">{item.text}</p>
                            )}
                        </div>
                    </div>
                </Reveal>
            ))}
        </div>
    );
}

function TestimonialsBlock({ data }: { data: TestimonialsData }) {
    const testimonials = data.testimonials ?? [];
    if (testimonials.length === 0) return null;

    return (
        <div className="not-prose grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {testimonials.map((t, i) => (
                <Reveal key={i} delay={i * 60} className="h-full">
                    <figure className="neu flex h-full flex-col justify-between rounded-[16px] p-7">
                        <blockquote className="text-sm leading-relaxed text-ink">
                            &ldquo;{t.quote}&rdquo;
                        </blockquote>
                        <figcaption className="mt-6 flex items-center gap-3">
                            {t.avatar && (
                                <img
                                    src={t.avatar}
                                    alt=""
                                    loading="lazy"
                                    className="h-10 w-10 shrink-0 rounded-full object-cover"
                                />
                            )}
                            <div>
                                <p className="font-semibold tracking-tight">{t.author}</p>
                                <p className="mt-0.5 text-xs text-muted">
                                    {[t.role, t.company].filter(Boolean).join(' · ')}
                                </p>
                            </div>
                        </figcaption>
                    </figure>
                </Reveal>
            ))}
        </div>
    );
}

function FormBlock({ data }: { data: FormBlockData }) {
    if (!data.form) return null;

    return (
        <Reveal>
            <div className="not-prose neu rounded-[16px] p-6 sm:p-8">
                {data.form.name && (
                    <p className="mb-1 font-display text-lg font-semibold tracking-tight">{data.form.name}</p>
                )}
                {data.form.description && <p className="mb-5 text-sm text-muted">{data.form.description}</p>}
                <PublicForm form={data.form} />
            </div>
        </Reveal>
    );
}

const RENDERERS: Record<Block['type'], ComponentType<{ data: never }>> = {
    paragraph: Paragraph,
    heading: Heading,
    image: ImageBlock,
    gallery: Gallery,
    video: Video,
    quote: Quote,
    callout: Callout,
    divider: Divider,
    list: ListBlock,
    table: TableBlock,
    button: ButtonBlock,
    embed: EmbedBlock,
    image_text: ImageText,
    columns: Columns,
    faq: FaqBlock,
    related_services: RelatedServices,
    related_projects: RelatedProjects,
    related_products: RelatedProducts,
    hero: Hero,
    cta: Cta,
    stats: Stats,
    logo_cloud: LogoCloud,
    card_grid: CardGrid,
    carousel: Carousel,
    tabs: TabsBlock,
    timeline: Timeline,
    testimonials: TestimonialsBlock,
    form: FormBlock,
};

export function BlockRenderer({ blocks }: { blocks: Block[] }) {
    return (
        <div className="article-content">
            {blocks.map((block) => {
                const Renderer = RENDERERS[block.type];

                if (!Renderer) return null;

                return <Renderer key={block.id} data={block.data as never} />;
            })}
        </div>
    );
}
