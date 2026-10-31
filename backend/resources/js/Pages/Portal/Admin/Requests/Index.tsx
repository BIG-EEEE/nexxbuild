import { Link } from '@inertiajs/react';
import PortalLayout from '@/Layouts/PortalLayout';
import { REQUEST_PRIORITY_LABELS, REQUEST_PRIORITY_STYLES, REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import { type ProjectRequestItem } from '@/types/models';

// Colors are shared with the client-facing pages (@/lib/requestStatus) so
// the same status always reads the same color everywhere — but the label
// text stays admin-specific ("Awaiting Client", third person) rather than
// reusing the client-facing "Awaiting Your Input" (first person), since an
// admin triage queue and a client's own view of the same status warrant
// different phrasing.
const STATUS_LABELS: Record<string, string> = {
    open: 'Open',
    in_progress: 'In Progress',
    awaiting_client: 'Awaiting Client',
    resolved: 'Resolved',
    closed: 'Closed',
};

export default function RequestsIndex({ requests }: { requests: ProjectRequestItem[] }) {
    const openRequests = requests.filter((r) => r.status !== 'resolved' && r.status !== 'closed');
    const closedRequests = requests.filter((r) => r.status === 'resolved' || r.status === 'closed');

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Requests</h1>
            <p className="mt-1 text-sm text-muted">
                Everything clients have asked for, across every project.
            </p>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {openRequests.length === 0 && (
                    <p className="p-6 text-sm text-muted">Nothing open right now.</p>
                )}
                {openRequests.map((request) => (
                    <Link
                        key={request.id}
                        href={`/portal/admin/requests/${request.id}`}
                        className="flex items-center justify-between gap-4 p-5 transition-colors hover:bg-canvas"
                    >
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="font-medium text-ink">{request.title}</p>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${REQUEST_STATUS_STYLES[request.status]}`}
                                >
                                    {STATUS_LABELS[request.status]}
                                </span>
                                <span
                                    className={`text-[11px] font-medium ${REQUEST_PRIORITY_STYLES[request.priority]}`}
                                >
                                    {REQUEST_PRIORITY_LABELS[request.priority]}
                                </span>
                            </div>
                            <p className="mt-0.5 text-sm text-dim">
                                {request.project?.name} · {request.project?.client?.name ?? 'No client'} ·{' '}
                                {request.requester?.name ?? 'Unknown'}
                            </p>
                        </div>
                        {request.assignee && (
                            <span className="shrink-0 text-xs text-dim">→ {request.assignee.name}</span>
                        )}
                    </Link>
                ))}
            </div>

            {closedRequests.length > 0 && (
                <details className="group mt-6">
                    <summary className="inline-flex cursor-pointer list-none items-center gap-1.5 text-sm font-medium text-muted marker:content-none [&::-webkit-details-marker]:hidden hover:text-ink">
                        {closedRequests.length} resolved/closed
                    </summary>
                    <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                        {closedRequests.map((request) => (
                            <Link
                                key={request.id}
                                href={`/portal/admin/requests/${request.id}`}
                                className="flex items-center justify-between gap-4 p-5 opacity-60 transition-opacity hover:opacity-100"
                            >
                                <div>
                                    <p className="font-medium text-ink">{request.title}</p>
                                    <p className="mt-0.5 text-sm text-dim">
                                        {request.project?.name} ·{' '}
                                        {request.project?.client?.name ?? 'No client'}
                                    </p>
                                </div>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${REQUEST_STATUS_STYLES[request.status]}`}
                                >
                                    {STATUS_LABELS[request.status]}
                                </span>
                            </Link>
                        ))}
                    </div>
                </details>
            )}
        </PortalLayout>
    );
}
