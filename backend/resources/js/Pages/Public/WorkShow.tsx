import { Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, ArrowUpRight } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { CaseStudyBlock } from '@/components/marketing/CaseStudyBlock';
import { TechnologyBadge } from '@/components/marketing/TechnologyBadge';
import { type Project } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
import { ProjectFilm } from '@/components/marketing/case-study-blocks/ProjectFilm';
interface SeoPayload {
    title: string | null;
    description: string | null;
    path: string;
    canonical: string | null;
    image: string | null;
    robots: string;
}

interface NavProject {
    slug: string;
    name: string;
    summary: string | null;
    featured_image: string | null;
}

function formatYear(publishedAt: string | null): string | null {
    if (!publishedAt) return null;
    return new Date(publishedAt).getFullYear().toString();
}

export default function WorkShow({
    project,
    seo,
    next,
    previous,
}: {
    project: Project;
    seo: SeoPayload;
    next: NavProject | null;
    previous: NavProject | null;
}) {
    const year = formatYear(project.published_at);
    const hasImage = Boolean(project.featured_image);

    return (
        <PublicLayout>
            <Seo
                title={seo.title ?? project.name}
                description={seo.description ?? project.summary ?? undefined}
                path={seo.path}
                canonical={seo.canonical}
                image={seo.image}
                robots={seo.robots}
            />

            {/* Hero — typographic when there's no photography yet, image-anchored
                once a project has one (M4 §13: composition follows real media,
                not a forced template). */}
            <section className="mx-auto w-full px-5 pb-8 pt-16 text-center sm:px-6 lg:max-w-[85vw] lg:pt-24">
                <Reveal className="flex justify-center">
                    <Link
                        href="/work"
                        className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                    >
                        <ArrowLeft size={14} />
                        All work
                    </Link>
                </Reveal>

                <Reveal delay={60} className="mt-6 flex justify-center">
                    <span className="neu-subtle inline-flex items-center gap-2.5 rounded-full bg-canvas py-1 pl-1.5 pr-4">
                        <span className="neu-subtle inline-flex items-center gap-1.5 rounded-full bg-canvas px-2.5 py-1 text-xs font-medium text-accent">
                            <span className="h-2 w-2 rounded-full bg-accent" />
                            {project.categories?.[0]?.name ?? 'Selected work'}
                        </span>
                        {year && <span className="text-xs font-medium text-ink">{year}</span>}
                    </span>
                </Reveal>

                <Reveal delay={100}>
                    <h1 className="mt-6 font-display text-4xl font-semibold tracking-tight sm:text-5xl lg:text-6xl">
                        {project.name}
                    </h1>
                </Reveal>
                {project.summary && (
                    <Reveal delay={140}>
                        <p className="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-muted">
                            {project.summary}
                        </p>
                    </Reveal>
                )}
                {project.external_url && (
                    <Reveal delay={180} className="mt-6 flex justify-center">
                        <a
                            href={project.external_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1.5 text-sm font-medium text-accent hover:underline"
                        >
                            Visit live site
                            <ArrowUpRight size={14} />
                        </a>
                    </Reveal>
                )}
            </section>

            {hasImage && (
                <Reveal delay={160}>
                    <div className="mx-auto w-full px-5 sm:px-6 lg:max-w-[85vw] lg:px-8">
                        <div className="aspect-[21/9] w-full overflow-hidden rounded-[20px]">
                            <ResponsiveImage
                                sizes="(min-width: 1024px) 85vw, 100vw"
                                src={project.featured_image ?? undefined}
                                alt=""
                                className="h-full w-full object-cover"
                            />
                        </div>
                    </div>
                </Reveal>
            )}

            {/* Films come straight after the hero image: the project in motion. */}
            <ProjectFilm media={project.media ?? []} />

            {/* Metadata bar — elegant, not a database dump (M4 §14) */}
            <section className="mx-auto w-full px-5 py-10 sm:px-6 lg:max-w-[85vw] lg:py-14">
                <Reveal>
                    <div className="neu grid grid-cols-2 gap-6 rounded-[20px] bg-surface px-7 py-7 sm:grid-cols-4 sm:px-8">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                {project.role ? 'Role' : 'Client'}
                            </p>
                            <p className="mt-1.5 text-sm text-ink">
                                {project.role ?? project.client?.name ?? '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                Category
                            </p>
                            <p className="mt-1.5 text-sm text-ink">
                                {project.categories?.map((c) => c.name).join(', ') || '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                Services
                            </p>
                            <p className="mt-1.5 text-sm text-ink">
                                {project.services?.map((s) => s.name).join(', ') || '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">Year</p>
                            <p className="mt-1.5 text-sm text-ink">{year ?? '—'}</p>
                        </div>
                    </div>
                </Reveal>
            </section>

            {/* Narrative spine — fixed columns (M0 §E), each omitted entirely
                when the project has no real answer for it rather than padded. */}
            <section className="mx-auto w-full px-5 py-6 sm:px-6 lg:max-w-[85vw] lg:py-10">
                <div className="flex flex-col gap-14">
                    {project.overview && (
                        <Reveal>
                            <div className="max-w-2xl">
                                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    Overview
                                </p>
                                <p className="mt-3 text-lg leading-relaxed text-ink">{project.overview}</p>
                            </div>
                        </Reveal>
                    )}

                    {project.challenge && (
                        <Reveal delay={60}>
                            <div className="max-w-2xl border-t border-divider pt-10">
                                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    The challenge
                                </p>
                                <p className="mt-3 leading-relaxed text-muted">{project.challenge}</p>
                            </div>
                        </Reveal>
                    )}

                    {project.strategy && (
                        <Reveal delay={100}>
                            <div className="max-w-2xl border-t border-divider pt-10">
                                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    The approach
                                </p>
                                <p className="mt-3 leading-relaxed text-muted">{project.strategy}</p>
                            </div>
                        </Reveal>
                    )}

                    {/* Data-driven case-study blocks (M4 §6) — gallery, image+text,
                        full-bleed images, metrics, timeline, testimonial placement,
                        in whatever order and combination this project actually has. */}
                    {(project.sections ?? []).length > 0 && (
                        <div className="flex flex-col gap-14 border-t border-divider pt-10">
                            {(project.sections ?? []).map((section, i) => (
                                <CaseStudyBlock
                                    key={section.id}
                                    section={section}
                                    index={i}
                                    testimonials={project.testimonials ?? []}
                                />
                            ))}
                        </div>
                    )}

                    {project.technologies && project.technologies.length > 0 && (
                        <Reveal delay={140}>
                            <div className="border-t border-divider pt-10">
                                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    Technology
                                </p>
                                <div className="mt-4 flex flex-wrap gap-2">
                                    {project.technologies.map((technology) => (
                                        <TechnologyBadge key={technology.id} technology={technology} />
                                    ))}
                                </div>
                            </div>
                        </Reveal>
                    )}

                    {project.results && (
                        <Reveal delay={180}>
                            <div className="max-w-2xl border-t border-divider pt-10">
                                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    Results
                                </p>
                                <p className="mt-3 leading-relaxed text-muted">{project.results}</p>
                            </div>
                        </Reveal>
                    )}

                    {/* Testimonial gets real visual weight when one exists (M4 §18)
                        — and never renders a placeholder when one doesn't. Only
                        shown here if no 'testimonial' block already placed it. */}
                    {(project.testimonials ?? []).length > 0 &&
                        !(project.sections ?? []).some((s) => s.type === 'testimonial') && (
                            <div className="border-t border-divider pt-10">
                                <CaseStudyBlock
                                    section={{ id: 0, type: 'testimonial', content: {}, order: 0 }}
                                    index={0}
                                    testimonials={project.testimonials ?? []}
                                />
                            </div>
                        )}
                </div>
            </section>

            {/* Next project — encourages continued browsing (M4 §21) */}
            {(next || previous) && (
                <section className="border-t border-divider">
                    <div className="mx-auto grid w-full grid-cols-1 sm:grid-cols-2">
                        {previous && (
                            <Reveal>
                                <Link
                                    href={`/work/${previous.slug}`}
                                    className="group flex h-full flex-col justify-center gap-2 border-b border-divider px-5 py-14 sm:border-b-0 sm:border-r sm:px-10"
                                >
                                    <span className="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-dim">
                                        <ArrowLeft
                                            size={12}
                                            className="transition-transform group-hover:-translate-x-0.5"
                                        />
                                        Previous
                                    </span>
                                    <span className="font-display text-2xl font-semibold tracking-tight">
                                        {previous.name}
                                    </span>
                                </Link>
                            </Reveal>
                        )}
                        {next && (
                            <Reveal delay={60}>
                                <Link
                                    href={`/work/${next.slug}`}
                                    className="group flex h-full flex-col items-start justify-center gap-2 px-5 py-14 sm:items-end sm:px-10 sm:text-right"
                                >
                                    <span className="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-dim">
                                        Next
                                        <ArrowRight
                                            size={12}
                                            className="transition-transform group-hover:translate-x-0.5"
                                        />
                                    </span>
                                    <span className="font-display text-2xl font-semibold tracking-tight">
                                        {next.name}
                                    </span>
                                </Link>
                            </Reveal>
                        )}
                    </div>
                </section>
            )}

            <section className="mx-auto w-full px-5 py-20 lg:px-8 lg:py-28">
                <Reveal>
                    <div className="neu mx-auto max-w-2xl rounded-[24px] bg-surface px-8 py-12 text-center sm:px-12">
                        <h2 className="font-display text-2xl font-semibold tracking-tight sm:text-3xl">
                            Have a project worth building?
                        </h2>
                        <p className="mt-3 text-muted">
                            Tell us what you&apos;re building — we&apos;ll reply with an honest read on scope
                            and fit.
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
