import { Link } from '@inertiajs/react';
import PortalLayout from '@/Layouts/PortalLayout';
import { REQUEST_STATUS_LABELS, REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import { type ProjectRequestItem } from '@/types/models';

export default function ClientRequestsIndex({ requests }: { requests: ProjectRequestItem[] }) {
    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Requests</h1>
            <p className="mt-1 text-sm text-muted">
                Everything you&apos;ve asked for, across every project. Submit a new one from inside a
                project.
            </p>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {requests.length === 0 && (
                    <p className="p-6 text-sm text-muted">
                        Nothing yet — open a project and use &ldquo;New request&rdquo; when you need
                        something.
                    </p>
                )}
                {requests.map((request) => (
                    <Link
                        key={request.id}
                        href={`/portal/requests/${request.id}`}
                        className="flex items-center justify-between gap-4 p-5 transition-colors hover:bg-canvas"
                    >
                        <div>
                            <p className="font-medium text-ink">{request.title}</p>
                            <p className="mt-0.5 text-sm text-dim">{request.project?.name}</p>
                        </div>
                        <span
                            className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ${REQUEST_STATUS_STYLES[request.status]}`}
                        >
                            {REQUEST_STATUS_LABELS[request.status]}
                        </span>
                    </Link>
                ))}
            </div>
        </PortalLayout>
    );
}
