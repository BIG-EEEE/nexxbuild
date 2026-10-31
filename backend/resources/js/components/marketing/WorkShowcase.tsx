import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import { Reveal } from '@/components/marketing/Reveal';
import { type Project } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
export function WorkShowcase({
    projects,
    heading,
    description,
}: {
    projects: Project[];
    heading?: string | null;
    description?: string | null;
}) {
    if (projects.length === 0) return null;

    const [featured, ...rest] = projects;

    return (
        <section className="border-t border-divider bg-surface/40">
            <div className="mx-auto w-full px-5 py-20 lg:max-w-[85vw] lg:px-8 lg:py-28">
                <Reveal>
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div className="max-w-xl">
                            <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                                {heading || 'Recent work'}
                            </h2>
                            <p className="mt-3 text-muted">
                                {description || 'A studio that talks about craft should be able to show it.'}
                            </p>
                        </div>
                        <Link href="/work" className="text-sm font-medium text-accent hover:underline">
                            View all work →
                        </Link>
                    </div>
                </Reveal>

                <div className="mt-12 grid grid-cols-1 gap-6 lg:grid-cols-[1.4fr_1fr]">
                    {featured && (
                        <Reveal delay={60}>
                            <Link
                                href={`/work/${featured.slug}`}
                                className="group neu relative flex h-full min-h-[420px] flex-col justify-end overflow-hidden rounded-[var(--radius-xl)] bg-canvas p-8 lg:p-10"
                            >
                                {featured.featured_image ? (
                                    <div className="absolute inset-0">
                                        <ResponsiveImage
                                            sizes="(min-width: 1024px) 60vw, 100vw"
                                            src={featured.featured_image}
                                            alt=""
                                            className="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105"
                                        />
                                        <div className="absolute inset-0 bg-gradient-to-t from-canvas via-canvas/70 to-canvas/10" />
                                    </div>
                                ) : (
                                    <span
                                        aria-hidden="true"
                                        className="pointer-events-none absolute -right-4 -top-6 select-none font-display text-[9rem] font-semibold leading-none text-ink/[0.035]"
                                    >
                                        01
                                    </span>
                                )}
                                <div className="relative">
                                    <span className="font-mono text-xs uppercase tracking-wider text-dim">
                                        {featured.categories?.[0]?.name ?? 'Selected work'}
                                    </span>
                                    <h3 className="mt-3 flex items-start gap-2 font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                                        {featured.name}
                                        <ArrowUpRight
                                            size={22}
                                            className="mt-1.5 shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                                        />
                                    </h3>
                                    {featured.summary && (
                                        <p className="mt-4 max-w-md text-muted">{featured.summary}</p>
                                    )}
                                </div>
                            </Link>
                        </Reveal>
                    )}

                    <div className="flex flex-col gap-4">
                        {rest.map((project, i) => (
                            <Reveal key={project.slug} delay={120 + i * 60} className="h-full">
                                <Link
                                    href={`/work/${project.slug}`}
                                    className="group neu flex h-full items-center gap-4 rounded-[16px] p-4"
                                >
                                    <div className="relative aspect-square w-20 shrink-0 overflow-hidden rounded-[10px] bg-canvas">
                                        {project.featured_image ? (
                                            <ResponsiveImage
                                                sizes="80px"
                                                src={project.featured_image}
                                                alt=""
                                                className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                            />
                                        ) : (
                                            <span
                                                aria-hidden="true"
                                                className="flex h-full w-full items-center justify-center font-display text-xl font-semibold text-ink/[0.12]"
                                            >
                                                {String(i + 2).padStart(2, '0')}
                                            </span>
                                        )}
                                    </div>
                                    <div className="min-w-0">
                                        <span className="font-mono text-xs uppercase tracking-wider text-dim">
                                            {project.categories?.[0]?.name ?? 'Selected work'}
                                        </span>
                                        <h3 className="mt-1 truncate text-lg font-semibold tracking-tight">
                                            {project.name}
                                        </h3>
                                        {project.summary && (
                                            <p className="mt-1 line-clamp-1 text-sm text-muted">
                                                {project.summary}
                                            </p>
                                        )}
                                    </div>
                                </Link>
                            </Reveal>
                        ))}
                    </div>
                </div>
            </div>
        </section>
    );
}
