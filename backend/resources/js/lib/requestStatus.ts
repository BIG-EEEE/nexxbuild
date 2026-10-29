import { type RequestPriority, type RequestStatus } from '@/types/models';

/**
 * Mirrors App\Enums\RequestStatus/RequestPriority — centralized so every
 * page that shows a request (client dashboard, client requests, admin
 * requests inbox, project workspace) renders the same colors/labels
 * instead of each maintaining its own copy.
 */
export const REQUEST_STATUS_LABELS: Record<RequestStatus, string> = {
    open: 'Open',
    in_progress: 'In Progress',
    awaiting_client: 'Awaiting Your Input',
    resolved: 'Resolved',
    closed: 'Closed',
};

export const REQUEST_STATUS_STYLES: Record<RequestStatus, string> = {
    open: 'bg-blue-500/10 text-blue-500',
    in_progress: 'bg-amber-500/10 text-amber-500',
    awaiting_client: 'bg-accent/10 text-accent',
    resolved: 'bg-emerald-500/10 text-emerald-500',
    closed: 'bg-dim/10 text-dim',
};

export const REQUEST_PRIORITY_LABELS: Record<RequestPriority, string> = {
    low: 'Low',
    normal: 'Normal',
    high: 'High',
    urgent: 'Urgent',
};

export const REQUEST_PRIORITY_STYLES: Record<RequestPriority, string> = {
    low: 'text-dim',
    normal: 'text-muted',
    high: 'text-amber-500',
    urgent: 'text-red-500',
};
