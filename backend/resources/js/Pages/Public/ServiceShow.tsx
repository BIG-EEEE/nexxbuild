import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { Faq } from '@/components/marketing/Faq';
import { ServiceCta } from '@/components/marketing/ServiceCta';
import { TechnologyBadge } from '@/components/marketing/TechnologyBadge';
import { TimelineFactors } from '@/components/marketing/TimelineFactors';
import { RelatedProducts } from '@/components/marketing/RelatedProducts';
import { RelatedWork } from '@/components/marketing/RelatedWork';
import { ServicePricingTeaser } from '@/components/marketing/ServicePricingTeaser';
import { Icon } from '@/components/icons/Icon';
import { type PricingPlan, type Project, type Service } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
interface SeoPayload {
    title: string | null;
    description: string | null;
    path: string;
    canonical: string | null;
    image: string | null;
    robots: string;
}

export default function ServiceShow({
    service,
    seo,
    relatedServices,
    relatedProjects,
    relatedPlans,
}: {
    service: Service;
    seo: SeoPayload;
    relatedServices: Service[];
    relatedProjects: Project[];
    relatedPlans: PricingPlan[];
}) {
    return (
        <PublicLayout>
            <Seo
                title={seo.title ?? service.name}
                description={seo.description ?? service.short_description}
                path={seo.path}
                canonical={seo.canonical}
                image={seo.image}
                robots={seo.robots}
            />

            <section className="mx-auto w-full px-5 pb-8 pt-16 text-center sm:px-6 lg:max-w-[85vw] lg:pt-24">
                <Reveal className="flex justify-center">
                    <Link
                        href="/services"
                        className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                    >
                        <ArrowLeft size={14} />
                        All services
                    </Link>
                </Reveal>

                <Reveal delay={60} className="mt-6 flex justify-center">
                    <span className="flex h-12 w-12 items-center justify-center rounded-[14px] bg-accent/10 text-accent">
                        <Icon name={service.icon} size={22} />
                    </span>
                </Reveal>

                <Reveal delay={100}>
                    <h1 className="mt-5 font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        {service.name}
                    </h1>
                </Reveal>
                <Reveal delay={140}>
                    <p className="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-muted">
                        {service.tagline}
                    </p>
                </Reveal>

                <div className="mt-6">
                    <ServicePricingTeaser plans={relatedPlans} />
                </div>
            </section>

            {service.featured_image && (
                <Reveal delay={160}>
                    <div className="mx-auto lg:max-w-[85vw] px-5 sm:px-6 lg:px-8">
                        <div className="aspect-[21/9] w-full overflow-hidden rounded-[20px]">
                            <ResponsiveImage
                                sizes="(min-width: 1024px) 85vw, 100vw"
                                src={service.featured_image}
                                alt=""
                                className="h-full w-full object-cover"
                            />
                        </div>
                    </div>
                </Reveal>
            )}

            <section className="mx-auto lg:max-w-[85vw] px-5 py-16 sm:px-6 lg:px-8 lg:py-24">
                {service.problem && (
                    <Reveal>
                        <div className="max-w-2xl">
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                The problem
                            </p>
                            <p className="mt-3 text-lg leading-relaxed text-ink">{service.problem}</p>
                        </div>
                    </Reveal>
                )}

                <Reveal delay={80}>
                    <div className="mt-12 max-w-2xl border-t border-divider pt-10">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">What we do</p>
                        <p className="mt-3 leading-relaxed text-muted">{service.description}</p>
                    </div>
                </Reveal>

                {service.outcomes && service.outcomes.length > 0 && (
                    <Reveal delay={120}>
                        <div className="mt-12 max-w-2xl border-t border-divider pt-10">
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                What is included
                            </p>
                            <ul className="mt-4 flex flex-col gap-3">
                                {service.outcomes.map((outcome) => (
                                    <li key={outcome} className="flex gap-3 text-sm text-muted">
                                        <span
                                            aria-hidden="true"
                                            className="mt-2 h-1 w-1 shrink-0 rounded-full bg-accent"
                                        />
                                        {outcome}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </Reveal>
                )}

                {service.technologies && service.technologies.length > 0 && (
                    <Reveal delay={160}>
                        <div className="mt-12 border-t border-divider pt-10">
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                Technology
                            </p>
                            <div className="mt-4 flex flex-wrap gap-2">
                                {service.technologies.map((technology) => (
                                    <TechnologyBadge key={technology.id} technology={technology} />
                                ))}
                            </div>
                        </div>
                    </Reveal>
                )}

                <Reveal delay={200}>
                    <div className="mt-12 grid grid-cols-1 gap-6 border-t border-divider pt-10 sm:grid-cols-2">
                        <RelatedWork projects={relatedProjects} />
                        <RelatedProducts serviceSlug={service.slug} />
                    </div>
                </Reveal>

                <Reveal delay={240}>
                    <div className="mt-12 border-t border-divider pt-10">
                        <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-dim">
                            Typical engagement
                        </p>
                        <TimelineFactors />
                    </div>
                </Reveal>
            </section>

            {service.faqs && service.faqs.length > 0 && (
                <section className="mx-auto lg:max-w-[85vw] px-5 pb-16 sm:px-6 lg:px-8">
                    <Reveal>
                        <h2 className="font-display text-2xl font-semibold tracking-tight">
                            Questions about {service.name.toLowerCase()}
                        </h2>
                    </Reveal>
                    <Faq items={service.faqs} className="mt-6" />
                </section>
            )}

            <section className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                <ServiceCta slug={service.slug} />
            </section>

            {relatedServices.length > 0 && (
                <section className="border-t border-divider">
                    <div className="mx-auto lg:max-w-[85vw] px-5 py-16 lg:px-8 lg:py-20">
                        <Reveal>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                Other services
                            </p>
                        </Reveal>
                        <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            {relatedServices.map((related, i) => (
                                <Reveal key={related.slug} delay={i * 40}>
                                    <Link
                                        href={`/services/${related.slug}`}
                                        className="neu-subtle block rounded-[14px] p-5 transition-colors hover:bg-canvas/60"
                                    >
                                        <p className="font-semibold tracking-tight">{related.name}</p>
                                        <p className="mt-1 text-sm text-muted">{related.tagline}</p>
                                    </Link>
                                </Reveal>
                            ))}
                        </div>
                    </div>
                </section>
            )}
        </PublicLayout>
    );
}
