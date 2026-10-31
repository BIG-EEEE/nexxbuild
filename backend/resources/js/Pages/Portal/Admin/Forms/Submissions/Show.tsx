import { Link, router } from '@inertiajs/react';
import { ArrowLeft, Download, Trash2 } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { type FormFieldDef, type RepeaterSubFieldDef } from '@/types/forms';

type MinimalForm = { id: number; name: string; slug: string; fields: FormFieldDef[] };
type SubmissionStatus = 'new' | 'in_review' | 'needs_info' | 'processed' | 'converted' | 'archived';
type Submission = {
    id: number;
    data: Record<string, unknown>;
    status: SubmissionStatus;
    ip_address: string | null;
    created_at: string;
    converted_project_id: number | null;
    client: { id: number; name: string } | null;
    user: { id: number; name: string } | null;
};

const STATUSES: SubmissionStatus[] = ['new', 'in_review', 'needs_info', 'processed', 'converted', 'archived'];
const STATUS_LABELS: Record<SubmissionStatus, string> = {
    new: 'Submitted',
    in_review: 'Under Review',
    needs_info: 'Needs More Info',
    processed: 'Approved',
    converted: 'Converted to Project',
    archived: 'Archived',
};

function formatValue(field: { type: string }, value: unknown): string {
    if (value === undefined || value === null || value === '') return '—';
    if (Array.isArray(value)) return value.join(', ');
    if (field.type === 'checkbox' || field.type === 'consent') return value ? 'Yes' : 'No';
    return String(value);
}

export default function SubmissionShow({ form, submission }: { form: MinimalForm; submission: Submission }) {
    function updateStatus(status: SubmissionStatus) {
        router.put(`/portal/admin/forms/${form.slug}/submissions/${submission.id}`, { status }, { preserveScroll: true });
    }

    function destroy() {
        if (!confirm('Delete this submission? This cannot be undone.')) return;
        router.delete(`/portal/admin/forms/${form.slug}/submissions/${submission.id}`);
    }

    function convertToProject() {
        if (!confirm('Create a new Project from this request?')) return;
        router.post(`/portal/admin/forms/${form.slug}/submissions/${submission.id}/convert-to-project`);
    }

    return (
        <PortalLayout>
            <Link
                href={`/portal/admin/forms/${form.slug}/submissions`}
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Submissions
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">{form.name}</h1>
                    <p className="mt-1 text-sm text-muted">
                        Submitted {new Date(submission.created_at).toLocaleString()}
                        {submission.ip_address ? ` from ${submission.ip_address}` : ''}
                        {submission.client ? ` · Client: ${submission.client.name}` : ''}
                        {!submission.client && submission.user ? ` · ${submission.user.name}` : ''}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-3">
                    {submission.converted_project_id ? (
                        <Button asChild size="sm" variant="secondary">
                            <Link href={`/portal/admin/website/projects/${submission.converted_project_id}/edit`}>
                                View converted project
                            </Link>
                        </Button>
                    ) : (
                        <Button size="sm" variant="secondary" onClick={convertToProject}>
                            Convert to Project
                        </Button>
                    )}
                    <select
                        value={submission.status}
                        onChange={(e) => updateStatus(e.target.value as SubmissionStatus)}
                        className="input-inset rounded-[10px] border border-divider bg-canvas px-3 py-2 text-sm"
                    >
                        {STATUSES.map((s) => (
                            <option key={s} value={s}>
                                {STATUS_LABELS[s]}
                            </option>
                        ))}
                    </select>
                    <button
                        type="button"
                        onClick={destroy}
                        className="flex h-9 w-9 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                        aria-label="Delete submission"
                    >
                        <Trash2 size={16} />
                    </button>
                </div>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {form.fields.map((field) => {
                    const isFile = field.type === 'file' || field.type === 'multi_file';
                    const value = submission.data[field.name];

                    if (field.type === 'repeater') {
                        const rows = Array.isArray(value) ? (value as Record<string, unknown>[]) : [];
                        const subFields = (field.options as RepeaterSubFieldDef[] | null) ?? [];

                        return (
                            <div key={field.name} className="p-5">
                                <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-dim">
                                    {field.label} ({rows.length})
                                </p>
                                {rows.length === 0 && <p className="text-sm text-dim">—</p>}
                                <div className="flex flex-col gap-3">
                                    {rows.map((row, i) => (
                                        <div key={i} className="rounded-[12px] border border-divider p-4">
                                            <p className="mb-2 text-xs font-medium text-dim">
                                                {field.label} {i + 1}
                                            </p>
                                            <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                {subFields.map((sub) => {
                                                    const subValue = row[sub.name];
                                                    const subIsFile = sub.type === 'file' || sub.type === 'multi_file';

                                                    return (
                                                        <div key={sub.name} className="min-w-0">
                                                            <p className="text-[11px] uppercase tracking-wide text-dim">{sub.label}</p>
                                                            {subIsFile ? (
                                                                <div className="mt-0.5 flex flex-col gap-1">
                                                                    {(Array.isArray(subValue) ? subValue : subValue ? [subValue] : []).map(
                                                                        (_, fi) => (
                                                                            <a
                                                                                key={fi}
                                                                                href={`/portal/admin/forms/${form.slug}/submissions/${submission.id}/files/${field.name}/${i}/${sub.name}${
                                                                                    sub.type === 'multi_file' ? `?index=${fi}` : ''
                                                                                }`}
                                                                                className="inline-flex w-fit items-center gap-1.5 text-sm text-accent hover:underline"
                                                                            >
                                                                                <Download size={13} />
                                                                                File {sub.type === 'multi_file' ? fi + 1 : ''}
                                                                            </a>
                                                                        ),
                                                                    )}
                                                                    {!subValue && <p className="text-sm text-dim">—</p>}
                                                                </div>
                                                            ) : (
                                                                <p className="truncate text-sm text-ink">{formatValue(sub, subValue)}</p>
                                                            )}
                                                        </div>
                                                    );
                                                })}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        );
                    }

                    return (
                        <div key={field.name} className="grid grid-cols-1 gap-1 p-5 sm:grid-cols-[200px_1fr]">
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">{field.label}</p>
                            {isFile ? (
                                <div className="flex flex-col gap-1.5">
                                    {(Array.isArray(value) ? value : value ? [value] : []).map((_, i) => (
                                        <a
                                            key={i}
                                            href={`/portal/admin/forms/${form.slug}/submissions/${submission.id}/files/${field.name}${
                                                field.type === 'multi_file' ? `?index=${i}` : ''
                                            }`}
                                            className="inline-flex w-fit items-center gap-1.5 text-sm text-accent hover:underline"
                                        >
                                            <Download size={14} />
                                            Download file {field.type === 'multi_file' ? i + 1 : ''}
                                        </a>
                                    ))}
                                    {!value && <p className="text-sm text-dim">—</p>}
                                </div>
                            ) : (
                                <p className="whitespace-pre-wrap text-sm text-ink">{formatValue(field, value)}</p>
                            )}
                        </div>
                    );
                })}
            </div>
        </PortalLayout>
    );
}
