import { type OrderStatus } from '@/types/models';

/** Mirrors App\Enums\OrderStatus (M11 §12) — fulfilment state, separate from payment status. */
export const ORDER_STATUSES: OrderStatus[] = ['pending', 'processing', 'completed', 'cancelled', 'refunded'];

export const ORDER_STATUS_LABELS: Record<OrderStatus, string> = {
    pending: 'Pending',
    processing: 'Processing',
    completed: 'Completed',
    cancelled: 'Cancelled',
    refunded: 'Refunded',
};

export const ORDER_STATUS_STYLES: Record<OrderStatus, string> = {
    pending: 'bg-dim/10 text-dim',
    processing: 'bg-blue-500/10 text-blue-500',
    completed: 'bg-emerald-500/10 text-emerald-500',
    cancelled: 'bg-red-500/10 text-red-500',
    refunded: 'bg-purple-500/10 text-purple-500',
};
