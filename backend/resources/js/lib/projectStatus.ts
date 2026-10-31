import { type ProjectStatus } from '@/types/models';

/**
 * Mirrors App\Enums\ProjectStatus's label()/values() exactly — the backend
 * enum is the source of truth for what statuses exist; this just gives the
 * frontend a single place to render them consistently (M8 §8).
 */
export const PROJECT_STATUSES: ProjectStatus[] = [
    'inquiry',
    'planning',
    'active',
    'review',
    'client_approval',
    'on_hold',
    'completed',
    'archived',
    'cancelled',
];

export const PROJECT_STATUS_LABELS: Record<ProjectStatus, string> = {
    inquiry: 'Inquiry',
    planning: 'Planning',
    active: 'In Progress',
    review: 'Review',
    client_approval: 'Client Approval',
    on_hold: 'On Hold',
    completed: 'Completed',
    archived: 'Archived',
    cancelled: 'Cancelled',
};

export const PROJECT_STATUS_STYLES: Record<ProjectStatus, string> = {
    inquiry: 'bg-dim/10 text-dim',
    planning: 'bg-dim/10 text-dim',
    active: 'bg-blue-500/10 text-blue-500',
    review: 'bg-purple-500/10 text-purple-500',
    client_approval: 'bg-accent/10 text-accent',
    on_hold: 'bg-amber-500/10 text-amber-500',
    completed: 'bg-emerald-500/10 text-emerald-500',
    archived: 'bg-dim/10 text-dim',
    cancelled: 'bg-red-500/10 text-red-500',
};
