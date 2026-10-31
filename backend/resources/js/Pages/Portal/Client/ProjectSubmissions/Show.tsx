import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { type FormFieldDef, type RepeaterSubFieldDef } from '@/types/forms';

type MinimalForm = { id: number; name: string; slug: string; fields: FormFieldDef[] };
type Submission = { id: number; data: Record<string, unknown>; status: string; created_at: string };

const STATUS_LABELS: Record<string, string> = {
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

/**
 * A client's own read-only view of what they submitted — no file
 * download links (those stay admin-only per M17 §32; a client already
 * has their own copy of anything they uploaded) and no status control.
 */
export default function ClientProjectSubmissionShow({ form, submission }: { form: MinimalForm; submission: Submission }) {
    return (
        <PortalLayout>
            <Link
                href="/portal/project-submissions"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Project Requests
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">{form.name}</h1>
                    <p className="mt-1 text-sm text-muted">Submitted {new Date(submission.created_at).toLocaleString()}</p>
                </div>
                <span className="shrink-0 rounded-full bg-accent/10 px-2.5 py-1 text-xs font-medium text-accent">
                    {STATUS_LABELS[submission.status] ?? submission.status}
                </span>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {form.fields.map((field) => {
                    const value = submission.data[field.name];
                    const isFile = field.type === 'file' || field.type === 'multi_file';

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
                                                {subFields
                                                    .filter((sub) => sub.type !== 'file' && sub.type !== 'multi_file')
                                                    .map((sub) => (
                                                        <div key={sub.name} className="min-w-0">
                                                            <p className="text-[11px] uppercase tracking-wide text-dim">{sub.label}</p>
                                                            <p className="truncate text-sm text-ink">{formatValue(sub, row[sub.name])}</p>
                                                        </div>
                                                    ))}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        );
                    }

                    if (isFile) {
                        const count = Array.isArray(value) ? value.length : value ? 1 : 0;
                        return (
                            <div key={field.name} className="grid grid-cols-1 gap-1 p-5 sm:grid-cols-[200px_1fr]">
                                <p className="text-xs font-semibold uppercase tracking-wider text-dim">{field.label}</p>
                                <p className="text-sm text-ink">{count > 0 ? `${count} file${count === 1 ? '' : 's'} uploaded` : '—'}</p>
                            </div>
                        );
                    }

                    return (
                        <div key={field.name} className="grid grid-cols-1 gap-1 p-5 sm:grid-cols-[200px_1fr]">
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">{field.label}</p>
                            <p className="whitespace-pre-wrap text-sm text-ink">{formatValue(field, value)}</p>
                        </div>
                    );
                })}
            </div>
        </PortalLayout>
    );
}
