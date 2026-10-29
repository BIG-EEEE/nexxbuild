import { type MilestoneStatus } from '@/types/models';

/** Mirrors App\Enums\MilestoneStatus — shared between the admin milestone
 * manager and the client project workspace so the same status always
 * reads the same color/label in both places. */
export const MILESTONE_STATUS_LABELS: Record<MilestoneStatus, string> = {
    upcoming: 'Upcoming',
    in_progress: 'In Progress',
    review: 'In Review',
    approved: 'Approved',
    complete: 'Complete',
    blocked: 'Blocked',
};

export const MILESTONE_STATUS_STYLES: Record<MilestoneStatus, string> = {
    upcoming: 'bg-dim/10 text-dim',
    in_progress: 'bg-blue-500/10 text-blue-500',
    review: 'bg-purple-500/10 text-purple-500',
    approved: 'bg-accent/10 text-accent',
    complete: 'bg-emerald-500/10 text-emerald-500',
    blocked: 'bg-red-500/10 text-red-500',
};
