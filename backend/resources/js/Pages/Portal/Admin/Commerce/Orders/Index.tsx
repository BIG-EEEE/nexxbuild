import { Link, router } from '@inertiajs/react';
import { ChevronRight, Download } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Input } from '@/components/ui/input';
import { formatPrice } from '@/lib/formatPrice';
import { ORDER_STATUSES, ORDER_STATUS_LABELS, ORDER_STATUS_STYLES } from '@/lib/orderStatus';
import { PAYMENT_STATUSES, PAYMENT_STATUS_LABELS, PAYMENT_STATUS_STYLES } from '@/lib/paymentStatus';
import { type OrderRecord, type PricingCurrency } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function OrdersIndex({
    orders,
    filters,
}: {
    orders: OrderRecord[];
    filters: { status?: string; payment_status?: string; search?: string };
}) {
    const [search, setSearch] = useState(filters.search ?? '');

    function applyFilter(key: string, value: string) {
        router.get(
            '/portal/admin/commerce/orders',
            { ...filters, [key]: value || undefined },
            { preserveState: true },
        );
    }

    function submitSearch(e: FormEvent) {
        e.preventDefault();
        applyFilter('search', search);
    }

    return (
        <PortalLayout>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">Orders</h1>
                <a
                    href="/portal/admin/commerce/orders-export"
                    className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                >
                    <Download size={14} />
                    Export CSV
                </a>
            </div>
            <p className="mt-1 text-sm text-muted">
                Every purchase, its payment status, and fulfilment state.
            </p>

            <div className="mt-6 flex flex-wrap items-center gap-3">
                <form onSubmit={submitSearch} className="min-w-[220px] flex-1">
                    <Input
                        className={inputClasses}
                        placeholder="Search order #, name, email…"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                    />
                </form>
                <select
                    className={`${inputClasses} w-auto`}
                    value={filters.status ?? ''}
                    onChange={(e) => applyFilter('status', e.target.value)}
                >
                    <option value="">All statuses</option>
                    {ORDER_STATUSES.map((status) => (
                        <option key={status} value={status}>
                            {ORDER_STATUS_LABELS[status]}
                        </option>
                    ))}
                </select>
                <select
                    className={`${inputClasses} w-auto`}
                    value={filters.payment_status ?? ''}
                    onChange={(e) => applyFilter('payment_status', e.target.value)}
                >
                    <option value="">All payment statuses</option>
                    {PAYMENT_STATUSES.map((status) => (
                        <option key={status} value={status}>
                            {PAYMENT_STATUS_LABELS[status]}
                        </option>
                    ))}
                </select>
            </div>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {orders.length === 0 && <p className="p-6 text-sm text-muted">No orders yet.</p>}
                {orders.map((order) => (
                    <Link
                        key={order.id}
                        href={`/portal/admin/commerce/orders/${order.order_number}`}
                        className="flex items-center gap-3 p-5 transition-colors hover:bg-canvas"
                    >
                        <div className="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div className="min-w-0">
                                <p className="font-medium text-ink">{order.order_number}</p>
                                <p className="mt-0.5 text-sm text-muted">
                                    {order.customer_name} · {order.customer_email}
                                </p>
                                <p className="mt-0.5 text-xs text-dim">
                                    {order.items?.map((item) => item.product_name).join(', ')}
                                </p>
                            </div>
                            <div className="flex shrink-0 items-center gap-2">
                                <span className="text-sm font-medium text-ink">
                                    {formatPrice(order.total, order.currency as PricingCurrency)}
                                </span>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${PAYMENT_STATUS_STYLES[order.payment_status]}`}
                                >
                                    {PAYMENT_STATUS_LABELS[order.payment_status]}
                                </span>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${ORDER_STATUS_STYLES[order.status]}`}
                                >
                                    {ORDER_STATUS_LABELS[order.status]}
                                </span>
                            </div>
                        </div>
                        <ChevronRight size={16} className="shrink-0 text-dim" />
                    </Link>
                ))}
            </div>
        </PortalLayout>
    );
}
