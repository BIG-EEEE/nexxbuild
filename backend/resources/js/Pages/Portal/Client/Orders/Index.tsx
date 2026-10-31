import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { formatPrice } from '@/lib/formatPrice';
import { ORDER_STATUS_LABELS, ORDER_STATUS_STYLES } from '@/lib/orderStatus';
import { PAYMENT_STATUS_LABELS, PAYMENT_STATUS_STYLES } from '@/lib/paymentStatus';
import { type OrderRecord, type PricingCurrency } from '@/types/models';

/**
 * "My orders" (M11 §22) — scoped server-side to the signed-in user/client
 * (Portal\OrderController); this page never receives another customer's
 * order, so there's nothing further to filter here. Each row opens the
 * client-native order detail at /portal/orders/{order}, not the public
 * /receipt route — that one drops all portal chrome, since it's built to
 * also work for guests.
 */
export default function ClientOrdersIndex({ orders }: { orders: OrderRecord[] }) {
    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">My orders</h1>
            <p className="mt-1 text-sm text-muted">Every purchase you&apos;ve made through KMD.</p>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {orders.length === 0 && <p className="p-6 text-sm text-muted">No orders yet.</p>}
                {orders.map((order) => (
                    <Link
                        key={order.id}
                        href={`/portal/orders/${order.order_number}`}
                        className="flex items-center gap-3 p-5 transition-colors hover:bg-canvas"
                    >
                        <div className="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div className="min-w-0">
                                <p className="font-medium text-ink">{order.order_number}</p>
                                <p className="mt-0.5 text-sm text-muted">
                                    {order.items?.map((item) => item.product_name).join(', ')}
                                </p>
                                <p className="mt-0.5 text-xs text-dim">
                                    {new Date(order.created_at).toLocaleDateString()}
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
