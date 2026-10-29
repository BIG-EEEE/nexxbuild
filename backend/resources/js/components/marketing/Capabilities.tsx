import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import { Reveal } from '@/components/marketing/Reveal';
import { type Service } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
export function Capabilities({ services }: { services: Service[] }) {
    if (services.length === 0) return null;

    return (
        <section className="border-t border-divider">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                <Reveal>
                    <div className="max-w-xl">
                        <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                            What we build
                        </h2>
                        <p className="mt-3 text-muted">
                            {services.length} disciplines, one team — no handoffs between "the WordPress
                            people" and "the software people."
                        </p>
                    </div>
                </Reveal>

                <div className="mt-12 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {services.map((service, i) => {
                        const isLast = i === services.length - 1;
                        // A lone card stranded in the final row (with dead
                        // space beside it) reads as broken, not intentional —
                        // span it full-width instead at whichever breakpoint
                        // would otherwise orphan it.
                        const spanSm = isLast && services.length % 2 === 1 && services.length > 2;
                        const spanLg = isLast && services.length % 3 === 1 && services.length > 3;

                        return (
                            <Reveal
                                key={service.slug}
                                delay={i * 40}
                                className={`h-full ${spanSm ? 'sm:col-span-2' : ''} ${spanLg ? 'lg:col-span-3' : ''}`}
                            >
                                <Link
                                    href={`/services/${service.slug}`}
                                    className={`group neu flex h-full rounded-[16px] ${
                                        spanSm || spanLg ? 'flex-col sm:flex-row sm:items-center' : 'flex-col'
                                    }`}
                                >
                                    {service.featured_image && (
                                        <div
                                            className={`overflow-hidden ${
                                                spanSm || spanLg
                                                    ? 'aspect-[3/2] shrink-0 rounded-t-[16px] sm:aspect-square sm:w-40 sm:rounded-l-[16px] sm:rounded-tr-none'
                                                    : 'aspect-[3/2] rounded-t-[16px]'
                                            }`}
                                        >
                                            <ResponsiveImage
                                                sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                                                src={service.featured_image}
                                                alt=""
                                                loading="lazy"
                                                className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                            />
                                        </div>
                                    )}
                                    <div className="flex flex-1 flex-col p-6">
                                        <span className="font-mono text-xs text-dim">
                                            {String(i + 1).padStart(2, '0')}
                                        </span>
                                        <span className="mt-2 flex items-start gap-1.5 text-lg font-semibold tracking-tight">
                                            <span>{service.name}</span>
                                            <ArrowUpRight
                                                size={16}
                                                className="mt-0.5 shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                                            />
                                        </span>
                                        <span className="mt-1.5 text-sm text-muted">{service.tagline}</span>
                                    </div>
                                </Link>
                            </Reveal>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}
