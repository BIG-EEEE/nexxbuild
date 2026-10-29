import { router } from '@inertiajs/react';
import { Download, UserPlus } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { INQUIRY_STATUSES, INQUIRY_STATUS_LABELS, INQUIRY_STATUS_STYLES } from '@/lib/inquiryStatus';
import { type ContactSubmission, type InquiryStatus } from '@/types/models';

export default function InquiriesIndex({ submissions }: { submissions: ContactSubmission[] }) {
    function updateStatus(submission: ContactSubmission, status: InquiryStatus) {
        router.put(`/portal/admin/inquiries/${submission.id}/status`, { status }, { preserveScroll: true });
    }

    function convert(submission: ContactSubmission) {
        if (!confirm(`Create a client from "${submission.company || submission.name}"?`)) return;
        router.post(`/portal/admin/inquiries/${submission.id}/convert`, {}, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">Inquiries</h1>
                <a
                    href="/portal/admin/inquiries-export"
                    className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                >
                    <Download size={14} />
                    Export CSV
                </a>
            </div>
            <p className="mt-1 text-sm text-muted">
                Every contact form submission from the public site — convert the ones worth pursuing into a
                client.
            </p>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {submissions.length === 0 && (
                    <p className="p-6 text-sm text-muted">No inquiries yet — they&apos;ll show up here.</p>
                )}
                {submissions.map((submission) => (
                    <div
                        key={submission.id}
                        className="flex flex-col gap-3 p-5 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="font-medium text-ink">{submission.name}</p>
                                {submission.company && (
                                    <span className="text-sm text-muted">— {submission.company}</span>
                                )}
                                {submission.converted_client && (
                                    <span className="rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-medium text-emerald-500">
                                        Converted
                                    </span>
                                )}
                            </div>
                            <p className="mt-0.5 text-sm text-dim">
                                {submission.email}
                                {submission.service && ` · ${submission.service}`}
                                {submission.pricing_plan && ` · ${submission.pricing_plan.name}`}
                            </p>
                            <p className="mt-2 max-w-2xl text-sm text-muted">{submission.message}</p>
                        </div>
                        {!submission.converted_client && (
                            <div className="flex shrink-0 items-center gap-2">
                                <select
                                    aria-label={`Status for ${submission.name}`}
                                    className={`rounded-full border-0 px-2.5 py-1 text-xs font-medium ${INQUIRY_STATUS_STYLES[submission.status]}`}
                                    value={submission.status}
                                    onChange={(e) =>
                                        updateStatus(submission, e.target.value as InquiryStatus)
                                    }
                                >
                                    {INQUIRY_STATUSES.map((status) => (
                                        <option key={status} value={status}>
                                            {INQUIRY_STATUS_LABELS[status]}
                                        </option>
                                    ))}
                                </select>
                                <Button variant="secondary" size="sm" onClick={() => convert(submission)}>
                                    <UserPlus size={14} />
                                    Convert to client
                                </Button>
                            </div>
                        )}
                    </div>
                ))}
            </div>
        </PortalLayout>
    );
}
