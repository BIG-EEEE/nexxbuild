import { Link } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Clock, Download, Package, XCircle } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/formatPrice';
import { PAYMENT_STATUS_LABELS } from '@/lib/paymentStatus';
import { type OrderRecord, type PricingCurrency } from '@/types/models';

const STATUS_PRESENTATION = {
    paid: { icon: CheckCircle2, iconClass: 'bg-emerald-500/10 text-emerald-500' },
    pending: { icon: Clock, iconClass: 'bg-amber-500/10 text-amber-500' },
    failed: { icon: XCircle, iconClass: 'bg-red-500/10 text-red-500' },
    refunded: { icon: CheckCircle2, iconClass: 'bg-purple-500/10 text-purple-500' },
} as const;

/**
 * The client-portal-native order detail — stays inside PortalLayout,
 * unlike the public /receipt route a client could also reach (e.g. from
 * the confirmation email), which is deliberately guest-friendly and
 * therefore carries no portal chrome at all.
 */
export default function ClientOrderShow({ order }: { order: OrderRecord }) {
    const currency = order.currency as PricingCurrency;
    const presentation = STATUS_PRESENTATION[order.payment_status];
    const Icon = presentation.icon;

    return (
        <PortalLayout>
            <div className="print:hidden">
                <Link
                    href="/portal/orders"
                    className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                >
                    <ArrowLeft size={14} />
                    My orders
                </Link>
            </div>

            <div className="mt-4 flex items-center gap-3">
                <span
                    className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-full ${presentation.iconClass}`}
                >
                    <Icon size={18} />
                </span>
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">
                        {order.order_number}
                    </h1>
                    <p className="text-sm text-muted">{new Date(order.created_at).toLocaleString()}</p>
                </div>
            </div>

            <div className="neu mt-6 flex flex-col gap-6 rounded-[20px] p-7 print:border print:border-divider print:shadow-none">
                <div className="flex items-center justify-between">
                    <span className="font-display text-sm font-semibold tracking-wide">
                        {order.order_number}
                    </span>
                    <span className="rounded-full bg-canvas px-2.5 py-1 text-xs font-medium text-dim">
                        {PAYMENT_STATUS_LABELS[order.payment_status]}
                    </span>
                </div>

                <div>
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">Customer</p>
                    <p className="mt-1 text-sm text-ink">{order.customer_name}</p>
                    <p className="text-sm text-muted">{order.customer_email}</p>
                </div>

                <div>
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">Items</p>
                    <div className="mt-2 flex flex-col divide-y divide-divider">
                        {order.items?.map((item) => (
                            <div key={item.id} className="flex items-center gap-3 py-2.5">
                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-canvas text-dim">
                                    <Package size={13} strokeWidth={1.5} />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm text-ink">{item.product_name}</p>
                                    <p className="text-xs text-dim">Qty {item.quantity}</p>
                                </div>
                                <p className="shrink-0 text-sm text-ink">
                                    {formatPrice(item.subtotal, currency)}
                                </p>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="flex items-center justify-between border-t border-divider pt-4 font-medium">
                    <span>Total</span>
                    <span>{formatPrice(order.total, currency)}</span>
                </div>

                {order.payment_reference && (
                    <p className="text-xs text-dim">Payment reference: {order.payment_reference}</p>
                )}
            </div>

            <div className="mt-6 flex flex-wrap items-center gap-3 print:hidden">
                <Button type="button" variant="secondary" onClick={() => window.print()}>
                    <Download size={16} />
                    Download receipt
                </Button>
                <Link href="/contact" className="text-sm text-accent hover:underline">
                    Questions about this order?
                </Link>
            </div>
        </PortalLayout>
    );
}
