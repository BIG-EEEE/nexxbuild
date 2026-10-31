import { Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { type Paginated } from '@/types/models';

type MinimalForm = { id: number; name: string; slug: string };
type Submission = {
    id: number;
    data: Record<string, unknown>;
    status: 'new' | 'in_review' | 'needs_info' | 'processed' | 'converted' | 'archived';
    created_at: string;
};

const STATUS_STYLES: Record<Submission['status'], string> = {
    new: 'bg-accent/10 text-accent',
    in_review: 'bg-amber-500/10 text-amber-500',
    needs_info: 'bg-orange-500/10 text-orange-500',
    processed: 'bg-emerald-500/10 text-emerald-500',
    converted: 'bg-blue-500/10 text-blue-500',
    archived: 'bg-canvas text-dim',
};

const STATUS_LABELS: Record<Submission['status'], string> = {
    new: 'Submitted',
    in_review: 'Under Review',
    needs_info: 'Needs More Info',
    processed: 'Approved',
    converted: 'Converted',
    archived: 'Archived',
};

function preview(data: Record<string, unknown>): string {
    if (typeof data.project_name === 'string' && data.project_name.trim() !== '') {
        return data.project_name;
    }
    const values = Object.values(data).filter((v) => typeof v === 'string' && v.trim() !== '');
    return (values[0] as string | undefined) ?? '—';
}

export default function SubmissionsIndex({
    form,
    submissions,
}: {
    form: MinimalForm;
    submissions: Paginated<Submission>;
}) {
    return (
        <PortalLayout>
            <Link
                href="/portal/admin/forms"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Forms
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">
                        {form.name} — Submissions
                    </h1>
                    <p className="mt-1 text-sm text-muted">
                        {submissions.total} submission{submissions.total === 1 ? '' : 's'} total.
                    </p>
                </div>
                <Link
                    href={`/portal/admin/forms/${form.slug}/edit`}
                    className="text-sm text-muted hover:text-ink"
                >
                    Edit form →
                </Link>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {submissions.data.length === 0 && (
                    <p className="p-6 text-sm text-muted">
                        No submissions yet — they'll appear here once someone submits.
                    </p>
                )}
                {submissions.data.map((submission) => (
                    <Link
                        key={submission.id}
                        href={`/portal/admin/forms/${form.slug}/submissions/${submission.id}`}
                        className="flex items-center justify-between gap-4 p-5 transition-opacity hover:opacity-80"
                    >
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-sm font-medium text-ink">
                                {preview(submission.data)}
                            </p>
                            <p className="mt-1 text-xs text-muted">
                                {new Date(submission.created_at).toLocaleString()}
                            </p>
                        </div>
                        <span
                            className={`shrink-0 rounded-full px-2.5 py-1 text-xs font-medium ${STATUS_STYLES[submission.status]}`}
                        >
                            {STATUS_LABELS[submission.status]}
                        </span>
                    </Link>
                ))}
            </div>

            {submissions.last_page > 1 && (
                <div className="mt-8 flex flex-wrap items-center justify-center gap-1.5">
                    {submissions.links.map((link, i) => (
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
