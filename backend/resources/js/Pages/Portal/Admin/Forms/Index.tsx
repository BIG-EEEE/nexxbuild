import { Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { type Paginated } from '@/types/models';

type AdminForm = {
    id: number;
    name: string;
    slug: string;
    status: 'draft' | 'active';
    is_multistep: boolean;
    submissions_count: number;
    updated_at: string;
};

export default function FormsIndex({ forms }: { forms: Paginated<AdminForm> }) {
    const headless = usePage<{ headless?: boolean }>().props.headless ?? false;

    function destroy(form: AdminForm) {
        if (!confirm(`Delete "${form.name}"? This cannot be undone.`)) return;
        router.delete(`/portal/admin/forms/${form.slug}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <Link
                href={headless ? '/portal' : '/portal/admin/website-manager'}
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                {headless ? 'Dashboard' : 'Website Manager'}
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Forms</h1>
                    <p className="mt-1 text-sm text-muted">
                        Build contact, application, and lead forms — then embed them into any page.
                    </p>
                </div>
                <Button asChild>
                    <Link href="/portal/admin/forms/create">
                        <Plus size={16} />
                        New form
                    </Link>
                </Button>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {forms.data.length === 0 && (
                    <p className="p-6 text-sm text-muted">
                        No forms yet — create a contact form or start from a template.
                    </p>
                )}
                {forms.data.map((form) => (
                    <div key={form.id} className="flex items-start justify-between gap-4 p-5">
                        <Link
                            href={`/portal/admin/forms/${form.slug}/edit`}
                            className="min-w-0 flex-1 transition-opacity hover:opacity-80"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="truncate font-medium text-ink">{form.name}</p>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${
                                        form.status === 'active'
                                            ? 'bg-emerald-500/10 text-emerald-500'
                                            : 'bg-canvas text-dim'
                                    }`}
                                >
                                    {form.status === 'active' ? 'Active' : 'Draft'}
                                </span>
                                {form.is_multistep && (
                                    <span className="rounded-full border border-divider px-2 py-0.5 text-[11px] text-dim">
                                        Multi-step
                                    </span>
                                )}
                            </div>
                            <p className="mt-1 text-xs text-muted">
                                {form.submissions_count} submission{form.submissions_count === 1 ? '' : 's'}
                            </p>
                        </Link>
                        <Link
                            href={`/portal/admin/forms/${form.slug}/submissions`}
                            className="shrink-0 text-sm text-accent hover:underline"
                        >
                            Submissions
                        </Link>
                        <button
                            type="button"
                            onClick={() => destroy(form)}
                            className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                            aria-label={`Delete ${form.name}`}
                        >
                            <Trash2 size={15} />
                        </button>
                    </div>
                ))}
            </div>

            {forms.last_page > 1 && (
                <div className="mt-8 flex flex-wrap items-center justify-center gap-1.5">
                    {forms.links.map((link, i) => (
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
