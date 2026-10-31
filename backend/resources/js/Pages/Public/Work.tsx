import { Link } from '@inertiajs/react';
import { ArrowUpRight, Play } from 'lucide-react';
import { useMemo, useState } from 'react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { CtaBand } from '@/components/marketing/CtaBand';
import { type Project, type ProjectCategory, type Service } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
function ProjectTags({ project }: { project: Project }) {
    const tags = [
        ...(project.categories?.map((c) => c.name) ?? []),
        ...(project.technologies?.slice(0, 3).map((t) => t.name) ?? []),
    ];

    if (tags.length === 0) return null;

    return (
        <div className="mt-4 flex flex-wrap gap-1.5">
            {tags.map((tag) => (
                <span
                    key={tag}
                    className="rounded-full border border-divider bg-surface px-2.5 py-1 text-[13px] text-muted"
                >
                    {tag}
                </span>
            ))}
        </div>
    );
}

function ProjectMeta({ project }: { project: Project }) {
    const year = project.published_at ? new Date(project.published_at).getFullYear() : null;
    return (
        <span className="text-sm font-medium text-dim">
            {project.categories?.[0]?.name ?? 'Selected work'}
            {year && ` · ${year}`}
        </span>
    );
}

/* The image is the card: large, uncropped by text, nothing laid over it. */
function ProjectImage({ project, sizes, eager = false }: { project: Project; sizes: string; eager?: boolean }) {
    return (
        <div className="neu relative aspect-[16/10] w-full overflow-hidden rounded-[var(--radius-xl)] bg-surface transition-transform duration-150 group-active:scale-[0.995]">
            {project.featured_image ? (
                <ResponsiveImage
                    sizes={sizes}
                    src={project.featured_image}
                    alt=""
                    width={1600}
                    height={1000}
                    loading={eager ? 'eager' : 'lazy'}
                    className="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.025]"
                />
            ) : (
                <div className="flex h-full w-full items-center justify-center font-display text-4xl font-semibold tracking-tight text-ink/10">
                    {project.name}
                </div>
            )}
            {project.has_film && (
                <span className="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-[#14100a] py-1.5 pl-2.5 pr-3 text-[13px] font-semibold text-white">
                    <Play size={12} fill="currentColor" aria-hidden="true" />
                    Film
                </span>
            )}
        </div>
    );
}

function FeaturedProjectCard({ project }: { project: Project }) {
    return (
        <Reveal>
            <Link href={`/work/${project.slug}`} className="group block">
                <ProjectImage project={project} sizes="(min-width: 1024px) 85vw, 100vw" eager />
                <div className="mt-7 grid gap-4 px-1 lg:grid-cols-2 lg:gap-10">
                    <div>
                        <ProjectMeta project={project} />
                        <h2 className="mt-2 flex items-center gap-2 font-display text-3xl font-semibold leading-[1.08] tracking-tight sm:text-4xl">
                            {project.name}
                            <ArrowUpRight
                                size={24}
                                className="shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                            />
                        </h2>
                    </div>
                    <div>
                        {project.summary && (
                            <p className="text-base leading-relaxed text-muted sm:text-lg">{project.summary}</p>
                        )}
                        <ProjectTags project={project} />
                    </div>
                </div>
            </Link>
        </Reveal>
    );
}

function ProjectCard({ project, index }: { project: Project; index: number }) {
    return (
        <Reveal delay={(index % 2) * 60}>
            <Link href={`/work/${project.slug}`} className="group block">
                <ProjectImage project={project} sizes="(min-width: 1024px) 42vw, (min-width: 640px) 50vw, 100vw" />
                <div className="mt-5 px-1">
                    <ProjectMeta project={project} />
                    <h3 className="mt-1.5 flex items-center gap-2 font-display text-2xl font-semibold leading-tight tracking-tight">
                        {project.name}
                        <ArrowUpRight
                            size={20}
                            className="shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                        />
                    </h3>
                    {project.summary && (
                        <p className="mt-2 max-w-xl text-base leading-relaxed text-muted">{project.summary}</p>
                    )}
                    <ProjectTags project={project} />
                </div>
            </Link>
        </Reveal>
    );
}

export default function Work({
    projects,
    categories,
    services,
}: {
    projects: Project[];
    categories: ProjectCategory[];
    services: Service[];
}) {
    const [activeCategory, setActiveCategory] = useState<number | null>(null);

    const filtered = useMemo(() => {
        if (activeCategory === null) return projects;
        return projects.filter((project) => project.categories?.some((c) => c.id === activeCategory));
    }, [projects, activeCategory]);

    const [featured, ...rest] = filtered;

    return (
        <PublicLayout>
            <Seo
                title="Portfolio: Web Design & Custom Software Projects in Ghana"
                description="Web design, custom software development and e-commerce projects by Kwesi Moore Digital in Ghana: Laravel and React platforms, WooCommerce systems, PWAs and AI tools."
                path="/work"
            />

            <section className="mx-auto w-full px-5 pb-8 pt-16 text-center sm:px-6 lg:max-w-[85vw] lg:pt-24">
                <Reveal className="flex justify-center">
                    <span className="neu-subtle inline-flex items-center gap-2.5 rounded-full bg-canvas py-1 pl-1.5 pr-4">
                        <span className="neu-subtle inline-flex items-center gap-1.5 rounded-full bg-canvas px-2.5 py-1 text-xs font-medium text-accent">
                            <span className="h-2 w-2 rounded-full bg-accent" />
                            Selected work
                        </span>
                        <span className="text-xs font-medium text-ink">
                            {projects.length} case stud{projects.length === 1 ? 'y' : 'ies'}
                        </span>
                    </span>
                </Reveal>
                <Reveal delay={80}>
                    <h1 className="mt-6 font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        Work built for real businesses, not a portfolio template.
                    </h1>
                </Reveal>
                <Reveal delay={140}>
                    <p className="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-muted">
                        Every project here is real, shipped work — no filler case studies to pad out the page.
                    </p>
                </Reveal>
            </section>

            {categories.length > 1 && (
                <Reveal delay={180}>
                    <div className="mx-auto flex w-full flex-wrap justify-center gap-2 px-5 py-8 sm:px-6">
                        <button
                            type="button"
                            onClick={() => setActiveCategory(null)}
                            className={`min-h-10 rounded-full border px-4 py-2 text-sm transition-colors ${
                                activeCategory === null
                                    ? 'border-ink bg-ink text-canvas'
                                    : 'border-divider text-muted hover:text-ink'
                            }`}
                        >
                            All work
                        </button>
                        {categories.map((category) => (
                            <button
                                key={category.id}
                                type="button"
                                onClick={() => setActiveCategory(category.id)}
                                className={`min-h-10 rounded-full border px-4 py-2 text-sm transition-colors ${
                                    activeCategory === category.id
                                        ? 'border-ink bg-ink text-canvas'
                                        : 'border-divider text-muted hover:text-ink'
                                }`}
                            >
                                {category.name}
                            </button>
                        ))}
                    </div>
                </Reveal>
            )}

            <div className="mx-auto w-full px-5 py-10 sm:px-6 lg:max-w-[85vw] lg:py-16">
                {filtered.length === 0 && (
                    <p className="py-20 text-center text-muted">No work in this category yet.</p>
                )}

                {featured && <FeaturedProjectCard project={featured} />}

                {rest.length > 0 && (
                    <div className="mt-16 grid grid-cols-1 gap-x-8 gap-y-14 sm:grid-cols-2 lg:mt-24">
                        {rest.map((project, i) => (
                            <ProjectCard key={project.slug} project={project} index={i} />
                        ))}
                    </div>
                )}
            </div>

            {services.length > 0 && (
                <section className="border-t border-divider">
                    <div className="mx-auto w-full px-5 py-16 sm:px-6 lg:max-w-[85vw] lg:py-20">
                        <Reveal>
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                Capabilities behind this work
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

            <CtaBand />
        </PublicLayout>
    );
}
