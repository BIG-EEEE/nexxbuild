import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, Clock, Download, Package, XCircle } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/formatPrice';
import { PAYMENT_STATUS_LABELS } from '@/lib/paymentStatus';
import { type OrderRecord, type PricingCurrency, type SiteSetting } from '@/types/models';

const STATUS_PRESENTATION = {
    paid: {
        icon: CheckCircle2,
        iconClass: 'bg-emerald-500/10 text-emerald-500',
        heading: 'Payment received',
        message: "You're all set — thanks for your order. A confirmation has been sent to your email.",
    },
    pending: {
        icon: Clock,
        iconClass: 'bg-amber-500/10 text-amber-500',
        heading: 'Payment pending',
        message:
            "We haven't confirmed this payment yet. This page will reflect the latest status once it's processed.",
    },
    failed: {
        icon: XCircle,
        iconClass: 'bg-red-500/10 text-red-500',
        heading: 'Payment failed',
        message:
            "This payment didn't go through. No charge was completed — you can try again from your cart.",
    },
    refunded: {
        icon: CheckCircle2,
        iconClass: 'bg-purple-500/10 text-purple-500',
        heading: 'Payment refunded',
        message: 'This order has been refunded.',
    },
} as const;

/**
 * Generated purely from the real Order/OrderItem/Payment rows (M11 §15) —
 * never a client-side "success" assumption. Reachable via a signed link
 * right after checkout, or by the owning customer/staff afterward.
 */
export default function Receipt({ order }: { order: OrderRecord }) {
    const { siteSettings } = usePage<{ siteSettings: SiteSetting }>().props;
    const currency = order.currency as PricingCurrency;
    const presentation = STATUS_PRESENTATION[order.payment_status];
    const Icon = presentation.icon;

    return (
        <PublicLayout>
            <Seo
                title={`Order ${order.order_number}`}
                path={`/receipt/${order.order_number}`}
                robots="noindex"
            />

            <section className="mx-auto max-w-xl px-5 py-16 lg:py-24">
                <div className="text-center">
                    <span
                        className={`mx-auto flex h-16 w-16 items-center justify-center rounded-full ${presentation.iconClass}`}
                    >
                        <Icon size={30} />
                    </span>
                    <h1 className="mt-5 font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                        {presentation.heading}
                    </h1>
                    <p className="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-muted">
                        {presentation.message}
                    </p>
                    <p className="mt-3 text-xs text-dim">
                        Order {order.order_number} · {new Date(order.created_at).toLocaleString()}
                    </p>
                </div>

                <div className="neu mt-8 flex flex-col gap-6 rounded-[20px] p-7 print:border print:border-divider print:shadow-none">
                    <div className="flex items-center justify-between">
                        <span className="font-display text-sm font-semibold tracking-wide">
                            {siteSettings.brand_name}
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

                <div className="mt-6 flex flex-col items-center gap-3 print:hidden">
                    <div className="flex flex-wrap items-center justify-center gap-3">
                        {order.payment_status === 'failed' ? (
                            <Button asChild>
                                <Link href="/cart">
                                    Try again
                                    <ArrowRight size={16} />
                                </Link>
                            </Button>
                        ) : (
                            <Button asChild variant="secondary">
                                <Link href="/shop">Continue browsing</Link>
                            </Button>
                        )}
                        <Button type="button" variant="secondary" onClick={() => window.print()}>
                            <Download size={16} />
                            Download receipt
                        </Button>
                    </div>
                    <p className="text-sm text-muted">
                        Questions about this order?{' '}
                        <Link href="/contact" className="text-accent hover:underline">
                            Get in touch
                        </Link>
                        .
                    </p>
                </div>
            </section>
        </PublicLayout>
    );
}
