import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { useEffect, useState, type CSSProperties, type PropsWithChildren } from 'react';
import { Button } from '@/components/ui/button';
import { tools, type Tool } from '@/data/tools';
import { type HomepageSetting } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
function ToolIcon({ tool, className = '' }: { tool: Tool; className?: string }) {
    if (!tool.path) {
        // ChatGPT — no accurate mark available, see data/tools.ts.
        return (
            <span className={`font-mono text-[10px] font-semibold ${className}`} aria-hidden="true">
                AI
            </span>
        );
    }

    return (
        <svg viewBox="0 0 24 24" fill="currentColor" className={className} aria-hidden="true">
            <path d={tool.path} />
        </svg>
    );
}

/**
 * CSS-transition entrance, not motion/react: motion's rAF-driven tweens
 * never progressed in this project's automated browser testing (elements
 * stayed pinned at their `initial` values indefinitely — verified via
 * computed style, traced to the automation tab reporting
 * `document.hidden === true` permanently, which throttles
 * requestAnimationFrame). CSS transitions ran correctly in the exact same
 * environment (proven by Reveal's IntersectionObserver-driven reveal in
 * M2). motion stays installed for a future case that genuinely needs it.
 */
function Stage({
    index,
    children,
    className = '',
    as: Tag = 'div',
}: PropsWithChildren<{ index: number; className?: string; as?: 'div' | 'span' | 'p' | 'h1' }>) {
    const [mounted, setMounted] = useState(false);
    // Deliberate: this is the standard "flip state one tick after mount to
    // trigger a CSS enter-transition" idiom, not the derivable-state
    // anti-pattern react-hooks/set-state-in-effect exists to catch.
    // eslint-disable-next-line react-hooks/set-state-in-effect
    useEffect(() => setMounted(true), []);

    const style: CSSProperties = {
        transitionTimingFunction: 'var(--ease-out)',
        transitionDelay: mounted ? `${100 + index * 90}ms` : '0ms',
    };

    return (
        <Tag
            style={style}
            className={`transition-[opacity,transform] duration-700 motion-reduce:transition-none ${
                mounted ? 'translate-y-0 opacity-100' : 'translate-y-3.5 opacity-0 motion-reduce:opacity-100'
            } ${className}`}
        >
            {children}
        </Tag>
    );
}

// Scattered around the portrait, fixed px offsets (not %) so the scatter
// radius stays predictable rather than blowing out at odd viewport widths.
const BADGE_POSITIONS: CSSProperties[] = [
    { top: '4%', left: '2%', rotate: '-6deg' },
    { top: '8%', right: '0%', rotate: '5deg' },
    { top: '34%', left: '-9%', rotate: '4deg' },
    { top: '38%', right: '-8%', rotate: '-4deg' },
    { bottom: '30%', left: '-6%', rotate: '-3deg' },
    { bottom: '26%', right: '-4%', rotate: '6deg' },
    { bottom: '4%', left: '4%', rotate: '3deg' },
    { bottom: '2%', right: '2%', rotate: '-5deg' },
];

export function Hero({ settings }: { settings: HomepageSetting }) {
    const [imageMounted, setImageMounted] = useState(false);
    // eslint-disable-next-line react-hooks/set-state-in-effect -- see Stage above
    useEffect(() => setImageMounted(true), []);

    return (
        <section className="relative overflow-hidden border-b border-divider">
            <div className="mx-auto max-w-6xl px-5 sm:px-6 lg:px-8">
                <Stage
                    index={0}
                    className="flex items-center justify-between border-b border-divider py-4 font-mono text-[11px] uppercase tracking-wider text-dim"
                >
                    <span>Digital Product Studio</span>
                    <span>Accra, Ghana</span>
                </Stage>
            </div>

            <div className="mx-auto px-5 pb-24 pt-14 text-center sm:px-6 lg:pb-36 lg:pt-20">
                <Stage index={1} className="text-sm text-muted">
                    {settings.hero_eyebrow || "Hello — we're"}
                </Stage>

                <div className="relative mb-32 mt-3 sm:mb-72 lg:mb-[19vw]">
                    <h1 className="break-words font-display font-semibold uppercase leading-[0.9] tracking-tight text-[10vw] sm:text-[11vw] lg:text-[8vw]">
                        <Stage as="span" index={2} className="block">
                            {settings.hero_headline_line_1 || 'WordPress'}
                        </Stage>
                        <Stage as="span" index={3} className="mt-1 block sm:mt-2">
                            {settings.hero_headline_line_2 || 'Software & AI'}
                        </Stage>
                    </h1>
                    {settings.hero_supporting_copy && (
                        <Stage
                            as="p"
                            index={3}
                            className="relative z-10 mx-auto mt-4 max-w-md text-sm normal-case tracking-normal text-muted"
                        >
                            {settings.hero_supporting_copy}
                        </Stage>
                    )}

                    <div
                        style={{ transitionTimingFunction: 'var(--ease-out)', transitionDelay: '300ms' }}
                        className={`pointer-events-none absolute inset-x-0 top-1/2 z-10 mx-auto h-[190px] w-[150px] -translate-y-[28%] transition-[opacity,transform] duration-[800ms] motion-reduce:transition-none sm:h-[460px] sm:w-[360px] lg:h-[34vw] lg:w-[26vw] ${
                            imageMounted
                                ? 'scale-100 opacity-100'
                                : 'scale-95 opacity-0 motion-reduce:opacity-100'
                        }`}
                    >
                        <ResponsiveImage
                            sizes="150px"
                            src={settings.hero_image_path || '/images/emmanuel-oti.png'}
                            alt={settings.hero_image_alt || ''}
                            className="h-full w-full object-cover object-top"
                            style={{
                                maskImage: 'linear-gradient(to bottom, black 82%, transparent 100%)',
                                WebkitMaskImage: 'linear-gradient(to bottom, black 82%, transparent 100%)',
                            }}
                        />

                        {tools.map((tool, i) => (
                            <span
                                key={tool.name}
                                title={tool.name}
                                role="img"
                                aria-label={tool.name}
                                style={{
                                    ...BADGE_POSITIONS[i % BADGE_POSITIONS.length],
                                    transitionTimingFunction: 'var(--ease-out)',
                                    transitionDelay: imageMounted ? `${480 + i * 45}ms` : '0ms',
                                }}
                                className={`neu-subtle pointer-events-auto absolute hidden h-9 w-9 items-center justify-center rounded-full bg-canvas text-ink transition-[opacity,transform] duration-500 motion-reduce:transition-none sm:flex ${
                                    imageMounted
                                        ? 'scale-100 opacity-100'
                                        : 'scale-90 opacity-0 motion-reduce:opacity-100'
                                }`}
                            >
                                <ToolIcon tool={tool} className="h-4 w-4" />
                            </span>
                        ))}
                    </div>
                </div>

                <Stage
                    index={4}
                    className="mx-auto mt-8 flex max-w-xs flex-wrap justify-center gap-2 sm:hidden"
                >
                    {tools.map((tool) => (
                        <span
                            key={tool.name}
                            title={tool.name}
                            role="img"
                            aria-label={tool.name}
                            className="flex h-8 w-8 items-center justify-center rounded-full border border-divider text-dim"
                        >
                            <ToolIcon tool={tool} className="h-3.5 w-3.5" />
                        </span>
                    ))}
                </Stage>

                <Stage index={5} className="mt-10 flex flex-wrap items-center justify-center gap-x-7 gap-y-4">
                    <Button asChild size="lg">
                        <Link href={settings.hero_primary_cta_href || '/contact'}>
                            {settings.hero_primary_cta_label || 'Start a project'}
                            <ArrowRight size={16} />
                        </Link>
                    </Button>
                    {settings.hero_secondary_cta_label && (
                        <Link
                            href={settings.hero_secondary_cta_href || '/work'}
                            className="text-sm font-medium text-ink underline-offset-4 hover:underline"
                        >
                            {settings.hero_secondary_cta_label}
                        </Link>
                    )}
                </Stage>

                {settings.hero_recent_work_note && (
                    <Stage as="p" index={6} className="mt-8 font-mono text-[11px] text-dim">
                        {settings.hero_recent_work_note}
                    </Stage>
                )}
            </div>
        </section>
    );
}
