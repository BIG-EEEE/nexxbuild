import { type InquiryStatus } from '@/types/models';

/** Mirrors App\Enums\InquiryStatus — the lightweight inquiry→client pipeline (M9 §8). */
export const INQUIRY_STATUSES: InquiryStatus[] = ['new', 'reviewing', 'contacted', 'proposal', 'won', 'lost'];

export const INQUIRY_STATUS_LABELS: Record<InquiryStatus, string> = {
    new: 'New',
    reviewing: 'Reviewing',
    contacted: 'Contacted',
    proposal: 'Proposal',
    won: 'Won',
    lost: 'Lost',
};

export const INQUIRY_STATUS_STYLES: Record<InquiryStatus, string> = {
    new: 'bg-blue-500/10 text-blue-500',
    reviewing: 'bg-amber-500/10 text-amber-500',
    contacted: 'bg-purple-500/10 text-purple-500',
    proposal: 'bg-accent/10 text-accent',
    won: 'bg-emerald-500/10 text-emerald-500',
    lost: 'bg-dim/10 text-dim',
};
