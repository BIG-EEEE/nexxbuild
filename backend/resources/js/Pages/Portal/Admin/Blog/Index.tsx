import { Link } from '@inertiajs/react';
import { ArrowUpRight, FileText, Tag, Tags, type LucideIcon } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';

type Card = {
    label: string;
    description: string;
    href: string;
    icon: LucideIcon;
    badge?: number;
};

/**
 * The M13 Blog hub — mirrors the Website Manager / Commerce / Communications
 * hub pattern exactly: one entry point, every card its own permission-
 * checked page (M13 §27).
 */
export default function BlogIndex({ postCount, draftCount }: { postCount: number; draftCount: number }) {
    const cards: Card[] = [
        {
            label: 'Posts',
            description: 'Every article — draft, scheduled, and published.',
            href: '/portal/admin/blog/posts',
            icon: FileText,
            badge: draftCount > 0 ? draftCount : undefined,
        },
        {
            label: 'Categories',
            description: 'The single editorial topic each post belongs to.',
            href: '/portal/admin/blog/categories',
            icon: Tag,
        },
        {
            label: 'Tags',
            description: 'Lightweight labels for cross-cutting topics.',
            href: '/portal/admin/blog/tags',
            icon: Tags,
        },
    ];

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Blog</h1>
            <p className="mt-1 text-sm text-muted">
                {postCount} {postCount === 1 ? 'post' : 'posts'} total.
            </p>

            <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {cards.map((card) => {
                    const Icon = card.icon;

                    return (
                        <Link
                            key={card.label}
                            href={card.href}
                            className="group neu flex flex-col gap-4 rounded-[16px] p-6 transition-colors hover:bg-surface/60"
                        >
                            <div className="flex items-center justify-between">
                                <span className="flex h-11 w-11 items-center justify-center rounded-full bg-accent/10 text-accent">
                                    <Icon size={20} />
                                </span>
                                <div className="flex items-center gap-2">
                                    {card.badge !== undefined && (
                                        <span className="rounded-full bg-accent px-2 py-0.5 text-[11px] font-semibold text-accent-ink">
                                            {card.badge} draft{card.badge === 1 ? '' : 's'}
                                        </span>
                                    )}
                                    <ArrowUpRight
                                        size={16}
                                        className="text-dim opacity-0 transition-opacity group-hover:opacity-100"
                                    />
                                </div>
                            </div>
                            <div>
                                <p className="font-display text-lg font-semibold tracking-tight">
                                    {card.label}
                                </p>
                                <p className="mt-1 text-sm text-muted">{card.description}</p>
                            </div>
                        </Link>
                    );
                })}
            </div>
        </PortalLayout>
    );
}
