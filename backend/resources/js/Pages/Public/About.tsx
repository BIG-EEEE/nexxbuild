import { Link } from '@inertiajs/react';
import { ArrowRight, ArrowUpRight, Blend, ChevronDown, Hammer, PenTool, Repeat } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { SocialLinks } from '@/components/marketing/SocialLinks';
import { type Project, type Service } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
const VALUES = [
    {
        icon: Hammer,
        name: 'Build, not just advise',
        description:
            'We don’t hand over a strategy deck and disappear. Every engagement ends with something shipped and working.',
    },
    {
        icon: Blend,
        name: 'The right tool, not the familiar one',
        description:
            'WordPress when WordPress is right. Laravel and React when it isn’t. We don’t force one stack onto every problem.',
    },
    {
        icon: PenTool,
        name: 'Design that survives contact with code',
        description: 'Interfaces designed to be built exactly as designed — not reinterpreted at handoff.',
    },
    {
        icon: Repeat,
        name: 'We use what we build',
        description:
            'KMD Docs Pro exists because we needed it ourselves first. Product thinking isn’t a slide — it’s how we work.',
    },
];

export default function About({ services, projects }: { services: Service[]; projects: Project[] }) {
    return (
        <PublicLayout>
            <Seo
                title="About"
                description="Kwesi Moore Digital is a WordPress, software, and AI systems studio founded by Emmanuel Oti in Accra, Ghana."
                path="/about"
            />

            <section className="mx-auto w-full px-5 pb-8 pt-16 text-center sm:px-6 lg:max-w-[85vw] lg:pt-24">
                <Reveal className="flex justify-center">
                    <span className="neu-subtle inline-flex items-center gap-2.5 rounded-full bg-canvas py-1 pl-1.5 pr-4">
                        <span className="neu-subtle inline-flex items-center gap-1.5 rounded-full bg-canvas px-2.5 py-1 text-xs font-medium text-accent">
                            <span className="h-2 w-2 rounded-full bg-accent" />
                            Solo-founder studio
                        </span>
                        <span className="text-xs font-medium text-ink">Accra, Ghana</span>
                    </span>
                </Reveal>
                <Reveal delay={80}>
                    <h1 className="mt-6 font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        A studio built by someone who does the work.
                    </h1>
                </Reveal>
                <Reveal delay={140}>
                    <p className="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-muted">
                        Kwesi Moore Digital started as one WordPress developer taking on client projects, and
                        grew into a studio because the work outgrew what a single freelance engagement could
                        cover — real software, ecommerce systems, and AI-driven automation, not just another
                        theme install.
                    </p>
                </Reveal>
            </section>

            <section>
                <div className="mx-auto lg:max-w-[85vw] px-5 py-10 lg:px-8 lg:py-16">
                    <Reveal>
                        <div className="neu grid grid-cols-1 items-start gap-10 rounded-[24px] bg-surface p-7 sm:p-10 lg:grid-cols-[220px_1fr] lg:gap-12">
                            <div>
                                <ResponsiveImage
                                    sizes="(min-width: 1024px) 220px, 100vw"
                                    src="/images/emmanuel-oti.png"
                                    alt="Emmanuel Oti, founder of Kwesi Moore Digital"
                                    width={220}
                                    height={275}
                                    className="w-full rounded-[16px] object-cover"
                                />
                                <p className="mt-4 font-semibold">Emmanuel Oti</p>
                                <p className="text-sm text-muted">Founder — Accra, Ghana</p>
                                <SocialLinks className="mt-4" />
                            </div>

                            <div className="max-w-2xl space-y-5 text-muted">
                                <p>
                                    KMD is founded and led by Emmanuel Oti, a WordPress developer and
                                    Elementor Pro expert with several years building custom sites for
                                    businesses, agencies, startups, and local service companies — the kind of
                                    client work that teaches you fast what actually matters: speed, structure,
                                    and a site the client’s own team can maintain after launch.
                                </p>
                                <p>
                                    Before WordPress, there was meteorology and climate science, then data
                                    analysis — a background that shows up less in the finished sites than in
                                    how they get built: methodically, with an instinct for structure over
                                    decoration.
                                </p>
                                <p>
                                    That WordPress foundation is still core to what KMD does. But client
                                    problems stopped fitting neatly into "build a WordPress site" — ecommerce
                                    systems that needed real backend logic, internal tools that needed a real
                                    database, and repetitive workflows that needed automation, not another
                                    manual process. That’s the studio KMD became: WordPress and Elementor
                                    where that’s the right tool, Laravel and React where it isn’t, and AI
                                    systems wired into the workflow where it actually removes work instead of
                                    adding a dashboard.
                                </p>
                                <details className="group">
                                    <summary className="inline-flex cursor-pointer list-none items-center gap-1.5 text-sm font-medium text-accent marker:content-none [&::-webkit-details-marker]:hidden hover:underline">
                                        <span className="group-open:hidden">Read more</span>
                                        <span className="hidden group-open:inline">Show less</span>
                                        <ChevronDown
                                            size={14}
                                            className="transition-transform duration-300 group-open:rotate-180"
                                        />
                                    </summary>
                                    <div className="mt-5">
                                        <p>
                                            KMD also builds its own software — starting with KMD Docs Pro, a
                                            self-hosted documentation platform for WordPress. Building for
                                            ourselves keeps us honest about what we ask clients to ship.
                                        </p>
                                    </div>
                                </details>
                            </div>
                        </div>
                    </Reveal>
                </div>
            </section>

            <section>
                <div className="mx-auto lg:max-w-[85vw] px-5 py-10 lg:px-8 lg:py-16">
                    <Reveal>
                        <h2 className="text-center font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                            What we actually value
                        </h2>
                    </Reveal>
                    <div className="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        {VALUES.map((value, i) => {
                            const Icon = value.icon;
                            return (
                                <Reveal key={value.name} delay={i * 50}>
                                    <div className="neu h-full rounded-[16px] p-7">
                                        <span className="flex h-10 w-10 items-center justify-center rounded-[10px] bg-accent/10 text-accent">
                                            <Icon size={18} />
                                        </span>
                                        <p className="mt-5 font-semibold tracking-tight">{value.name}</p>
                                        <p className="mt-2 text-sm leading-relaxed text-muted">
                                            {value.description}
                                        </p>
                                    </div>
                                </Reveal>
                            );
                        })}
                    </div>
                </div>
            </section>

            {services.length > 0 && (
                <section>
                    <div className="mx-auto lg:max-w-[85vw] px-5 py-10 lg:px-8 lg:py-16">
                        <Reveal>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                What we build
                            </p>
                        </Reveal>
                        <div className="mt-5 flex flex-wrap gap-2">
                            {services.map((service, i) => (
                                <Reveal key={service.slug} delay={i * 30}>
                                    <Link
                                        href={`/services/${service.slug}`}
                                        className="neu-subtle inline-flex items-center rounded-full bg-canvas px-4 py-2 text-sm text-ink transition-colors hover:text-accent"
                                    >
                                        {service.name}
                                    </Link>
                                </Reveal>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            {projects.length > 0 && (
                <section>
                    <div className="mx-auto lg:max-w-[85vw] px-5 py-10 lg:px-8 lg:py-16">
                        <Reveal>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                Selected work
                            </p>
                        </Reveal>
                        <div className="mt-5 flex flex-col divide-y divide-divider border-t border-divider">
                            {projects.map((project, i) => (
                                <Reveal key={project.slug} delay={i * 30}>
                                    <Link
                                        href={`/work/${project.slug}`}
                                        className="group flex items-center justify-between gap-3 py-4 text-sm text-ink transition-colors hover:text-accent"
                                    >
                                        {project.name}
                                        <ArrowUpRight
                                            size={14}
                                            className="shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                                        />
                                    </Link>
                                </Reveal>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            <section className="mx-auto lg:max-w-[85vw] px-5 py-20 text-center lg:px-8 lg:py-28">
                <Reveal>
                    <div className="neu mx-auto max-w-2xl rounded-[24px] bg-surface px-8 py-12 sm:px-12">
                        <h2 className="font-display text-2xl font-semibold tracking-tight sm:text-3xl">
                            Have a project in mind?
                        </h2>
                        <p className="mt-3 text-muted">
                            Tell us what you&apos;re building — we reply with an honest read on scope and fit.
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
