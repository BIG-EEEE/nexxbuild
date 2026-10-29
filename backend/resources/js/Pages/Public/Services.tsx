import { Link } from '@inertiajs/react';
import { ArrowRight, ArrowUpRight } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { ServiceComparison } from '@/components/marketing/ServiceComparison';
import { type Service } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
type ServiceWithProjectCount = Service & { projects_count: number };

export default function Services({ services }: { services: ServiceWithProjectCount[] }) {
    return (
        <PublicLayout>
            <Seo
                title="Services"
                description="WordPress development, e-commerce, custom systems, WordPress engineering, UI/UX design, and performance & SEO from Kwesi Moore Digital."
                path="/services"
            />

            <section className="mx-auto w-full px-5 pb-8 pt-16 text-center sm:px-6 lg:max-w-[85vw] lg:pt-24">
                <Reveal className="flex justify-center">
                    <span className="neu-subtle inline-flex items-center gap-2.5 rounded-full bg-canvas py-1 pl-1.5 pr-4">
                        <span className="neu-subtle inline-flex items-center gap-1.5 rounded-full bg-canvas px-2.5 py-1 text-xs font-medium text-accent">
                            <span className="h-2 w-2 rounded-full bg-accent" />
                            Everything we build
                        </span>
                        <span className="text-xs font-medium text-ink">{services.length} capabilities</span>
                    </span>
                </Reveal>
                <Reveal delay={80}>
                    <h1 className="mt-6 font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        What we do, in detail.
                    </h1>
                </Reveal>
                <Reveal delay={140}>
                    <p className="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-muted">
                        Every project pulls from one or more of these — never stretched to fit a service we
                        don&apos;t actually offer.
                    </p>
                </Reveal>
            </section>

            <div className="mx-auto lg:max-w-[85vw] px-5 py-10 lg:px-8 lg:py-16">
                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    {services.map((service, i) => (
                        <Reveal key={service.slug} delay={Math.min(i * 40, 200)} className="h-full">
                            <Link
                                href={`/services/${service.slug}`}
                                className="group neu flex h-full flex-col rounded-[20px]"
                            >
                                {service.featured_image && (
                                    <div className="aspect-[16/9] w-full overflow-hidden rounded-t-[20px]">
                                        <ResponsiveImage
                                            sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                                            src={service.featured_image}
                                            alt=""
                                            loading="lazy"
                                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                        />
                                    </div>
                                )}
                                <div className="flex flex-1 flex-col p-7">
                                    <span className="flex items-center justify-between">
                                        <span className="font-mono text-xs text-dim">
                                            {String(i + 1).padStart(2, '0')}
                                        </span>
                                        {service.projects_count > 0 && (
                                            <span className="font-mono text-[11px] text-dim">
                                                {service.projects_count} project
                                                {service.projects_count === 1 ? '' : 's'}
                                            </span>
                                        )}
                                    </span>
                                    <span className="mt-2 flex items-start gap-1.5 font-display text-xl font-semibold tracking-tight">
                                        <span>{service.name}</span>
                                        <ArrowUpRight
                                            size={18}
                                            className="mt-1 shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                                        />
                                    </span>
                                    <p className="mt-1.5 text-sm text-muted">{service.tagline}</p>
                                    {service.problem && (
                                        <p className="mt-4 text-sm leading-relaxed text-ink">
                                            {service.problem}
                                        </p>
                                    )}
                                    <p className="mt-3 text-sm leading-relaxed text-muted">
                                        {service.short_description}
                                    </p>
                                    {service.technologies && service.technologies.length > 0 && (
                                        <div className="mt-5 flex flex-wrap gap-2">
                                            {service.technologies.slice(0, 4).map((tech) => (
                                                <span
                                                    key={tech.id}
                                                    className="rounded-full border border-divider px-2.5 py-1 font-mono text-[11px] text-dim"
                                                >
                                                    {tech.name}
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </Link>
                        </Reveal>
                    ))}
                </div>
            </div>

            <ServiceComparison services={services} />

            <section className="mx-auto lg:max-w-[85vw] px-5 py-20 text-center lg:px-8 lg:py-28">
                <Reveal>
                    <div className="neu mx-auto max-w-2xl rounded-[24px] bg-surface px-8 py-12 sm:px-12">
                        <h2 className="font-display text-2xl font-semibold tracking-tight sm:text-3xl">
                            Not sure which of these fits your project?
                        </h2>
                        <p className="mt-3 text-muted">
                            Tell us what you&apos;re building — we&apos;ll point you at the right one.
                        </p>
                        <Link
                            href="/contact"
                            className="mt-6 inline-flex items-center gap-2 font-display text-lg font-semibold tracking-tight text-accent hover:underline"
                        >
                            Start a project
                            <ArrowRight size={18} />
                        </Link>
                    </div>
                </Reveal>
            </section>
        </PublicLayout>
    );
}
