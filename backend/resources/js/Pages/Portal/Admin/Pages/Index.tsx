import { Link, router } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { type Page, type Paginated } from '@/types/models';

type AdminPage = Page & { author: { id: number; name: string } | null };

function StatusBadge({ page }: { page: AdminPage }) {
    if (page.status === 'draft') {
        return (
            <span className="rounded-full bg-canvas px-2 py-0.5 text-[11px] font-medium text-dim">Draft</span>
        );
    }

    const isScheduled = page.published_at && new Date(page.published_at) > new Date();

    if (isScheduled) {
        return (
            <span className="rounded-full bg-amber-500/10 px-2 py-0.5 text-[11px] font-medium text-amber-500">
                Scheduled
            </span>
        );
    }

    return (
        <span className="rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-medium text-emerald-500">
            Published
        </span>
    );
}

export default function PagesIndex({ pages }: { pages: Paginated<AdminPage> }) {
    function destroy(page: AdminPage) {
        if (!confirm(`Delete "${page.title}"? This cannot be undone.`)) return;
        router.delete(`/portal/admin/pages/${page.slug}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/website-manager"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Website Manager
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Pages</h1>
                    <p className="mt-1 text-sm text-muted">
                        Build standalone pages — About, Privacy Policy, Careers, landing pages — with no code.
                    </p>
                </div>
                <Button asChild>
                    <Link href="/portal/admin/pages/create">
                        <Plus size={16} />
                        New page
                    </Link>
                </Button>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {pages.data.length === 0 && (
                    <p className="p-6 text-sm text-muted">
                        No pages yet — create your first one (About, Privacy Policy, Terms, or a custom
                        landing page).
                    </p>
                )}
                {pages.data.map((page) => (
                    <div key={page.id} className="flex items-start justify-between gap-4 p-5">
                        <Link
                            href={`/portal/admin/pages/${page.slug}/edit`}
                            className="min-w-0 flex-1 transition-opacity hover:opacity-80"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="truncate font-medium text-ink">{page.title}</p>
                                <StatusBadge page={page} />
                            </div>
                            <p className="mt-1 text-xs text-muted">
                                /{page.slug} · {page.author ? page.author.name : 'No author'}
                            </p>
                        </Link>
                        <span className="shrink-0 text-xs text-dim">
                            {new Date(page.updated_at).toLocaleDateString()}
                        </span>
                        <button
                            type="button"
                            onClick={() => destroy(page)}
                            className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                            aria-label={`Delete ${page.title}`}
                        >
                            <Trash2 size={15} />
                        </button>
                    </div>
                ))}
            </div>

            {pages.last_page > 1 && (
                <div className="mt-8 flex flex-wrap items-center justify-center gap-1.5">
                    {pages.links.map((link, i) => (
                        <button
                            key={i}
                            type="button"
                            disabled={!link.url}
                            onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                            className={`flex h-9 min-w-9 items-center justify-center rounded-full px-2 text-sm transition-colors disabled:opacity-30 ${
                                link.active ? 'bg-accent text-accent-ink' : 'text-muted hover:text-ink'
                            }`}
                        />
                    ))}
                </div>
            )}
        </PortalLayout>
    );
}
