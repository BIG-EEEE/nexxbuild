import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Reveal } from '@/components/marketing/Reveal';
import { type Service } from '@/types/models';

const NEEDS: { need: string; slug: string }[] = [
    { need: 'A new business website', slug: 'websites-digital-experiences' },
    { need: 'An online store', slug: 'ecommerce' },
    { need: 'A custom workflow or dashboard', slug: 'custom-systems' },
    { need: 'Custom WordPress functionality', slug: 'wordpress-engineering' },
    { need: 'A new interface or product', slug: 'ui-ux-design' },
    { need: 'A slow or poor-performing site', slug: 'performance-seo-growth' },
    { need: 'A digital product of your own', slug: 'products-software' },
];

export function ServiceComparison({ services }: { services: Service[] }) {
    const bySlug = new Map(services.map((s) => [s.slug, s]));
    const rows = NEEDS.map((row) => ({ ...row, service: bySlug.get(row.slug) })).filter((row) => row.service);

    if (rows.length === 0) return null;

    return (
        <section className="border-t border-divider">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                <Reveal>
                    <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                        What do you actually need?
                    </h2>
                    <p className="mt-3 text-muted">
                        A shortcut to the right service, if you don&apos;t want to read all seven.
                    </p>
                </Reveal>

                <Reveal delay={80}>
                    <div className="neu mt-10 divide-y divide-divider rounded-[20px] bg-surface [&>a:first-child]:rounded-t-[20px] [&>a:last-child]:rounded-b-[20px]">
                        {rows.map((row) => (
                            <Link
                                key={row.slug}
                                href={`/services/${row.slug}`}
                                className="group flex items-center justify-between gap-4 px-6 py-5 transition-colors hover:bg-canvas/60 sm:px-8"
                            >
                                <span className="text-sm text-muted sm:text-base">{row.need}</span>
                                <span className="flex shrink-0 items-center gap-1.5 text-right font-semibold tracking-tight text-ink">
                                    {row.service!.name}
                                    <ArrowRight
                                        size={16}
                                        className="text-dim transition-transform group-hover:translate-x-0.5"
                                    />
                                </span>
                            </Link>
                        ))}
                    </div>
                </Reveal>
            </div>
        </section>
    );
}
