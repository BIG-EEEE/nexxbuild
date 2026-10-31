import { Reveal } from '@/components/marketing/Reveal';
import { TechnologyBadge } from '@/components/marketing/TechnologyBadge';
import { type Technology } from '@/types/models';

const CATEGORY_ORDER = ['Build', 'Design', 'Commerce', 'Growth'] as const;

const CATEGORY_COPY: Record<(typeof CATEGORY_ORDER)[number], string> = {
    Build: 'What ships the product.',
    Design: 'What it looks and feels like.',
    Commerce: 'What makes it sell.',
    Growth: 'What makes it findable.',
};

export function TechWall({ technologies }: { technologies: Technology[] }) {
    const grouped = CATEGORY_ORDER.map((category) => ({
        category,
        items: technologies.filter((t) => t.category === category),
    })).filter((group) => group.items.length > 0);

    if (grouped.length === 0) return null;

    // Bento layout: whichever category actually has the most tools earns
    // the wide horizontal slot, not a fixed "Build is always biggest"
    // assumption — this stays correct as technologies are added/removed.
    const [biggest, ...rest] = [...grouped].sort((a, b) => b.items.length - a.items.length);

    return (
        <section className="border-t border-divider">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                <Reveal>
                    <div className="max-w-xl">
                        <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                            The tools change. The standard doesn&apos;t.
                        </h2>
                        <p className="mt-3 text-muted">
                            Only what KMD can actually support — grouped by what it&apos;s for, not dumped as
                            a logo grid.
                        </p>
                    </div>
                </Reveal>

                <div className="mt-12 flex flex-col gap-6">
                    {biggest && (
                        <Reveal>
                            <div className="neu flex flex-col gap-6 rounded-[20px] p-7 sm:flex-row sm:items-center lg:p-9">
                                <div className="shrink-0 sm:w-52 lg:w-60">
                                    <p className="font-mono text-xs uppercase tracking-wider text-dim">
                                        {biggest.category}
                                    </p>
                                    <p className="mt-1 font-display text-xl font-semibold tracking-tight">
                                        {CATEGORY_COPY[biggest.category]}
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-2 sm:border-l sm:border-divider sm:pl-6">
                                    {biggest.items.map((technology) => (
                                        <TechnologyBadge key={technology.id} technology={technology} />
                                    ))}
                                </div>
                            </div>
                        </Reveal>
                    )}

                    {rest.length > 0 && (
                        <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            {rest.map((group, i) => (
                                <Reveal key={group.category} delay={(i + 1) * 60} className="h-full">
                                    <div className="neu flex h-full flex-col rounded-[20px] p-7">
                                        <p className="font-mono text-xs uppercase tracking-wider text-dim">
                                            {group.category}
                                        </p>
                                        <p className="mt-1 font-display text-lg font-semibold tracking-tight">
                                            {CATEGORY_COPY[group.category]}
                                        </p>
                                        <div className="mt-5 flex flex-wrap content-start gap-2">
                                            {group.items.map((technology) => (
                                                <TechnologyBadge
                                                    key={technology.id}
                                                    technology={technology}
                                                />
                                            ))}
                                        </div>
                                    </div>
                                </Reveal>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </section>
    );
}
