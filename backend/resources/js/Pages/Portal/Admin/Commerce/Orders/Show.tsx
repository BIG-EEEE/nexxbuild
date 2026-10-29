import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { formatPrice } from '@/lib/formatPrice';
import { ORDER_STATUSES, ORDER_STATUS_LABELS, ORDER_STATUS_STYLES } from '@/lib/orderStatus';
import { PAYMENT_STATUS_LABELS, PAYMENT_STATUS_STYLES } from '@/lib/paymentStatus';
import { type OrderRecord, type OrderStatus, type PricingCurrency } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function OrderShow({ order }: { order: OrderRecord }) {
    const { data, setData, put, processing } = useForm({
        status: order.status,
        notes: order.notes ?? '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        put(`/portal/admin/commerce/orders/${order.order_number}`, { preserveScroll: true });
    }

    const currency = order.currency as PricingCurrency;

    return (
        <PortalLayout>
            <div className="flex items-center justify-between">
                <Link
                    href="/portal/admin/commerce/orders"
                    className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                >
                    <ArrowLeft size={14} />
                    All orders
                </Link>
                <a
                    href={`/receipt/${order.order_number}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1.5 text-sm text-accent hover:underline"
                >
                    View public receipt
                    <ExternalLink size={13} />
                </a>
            </div>

            <div className="mt-3 flex flex-wrap items-center gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">{order.order_number}</h1>
                <span
                    className={`rounded-full px-2.5 py-1 text-xs font-medium ${PAYMENT_STATUS_STYLES[order.payment_status]}`}
                >
                    {PAYMENT_STATUS_LABELS[order.payment_status]}
                </span>
                <span
                    className={`rounded-full px-2.5 py-1 text-xs font-medium ${ORDER_STATUS_STYLES[order.status]}`}
                >
                    {ORDER_STATUS_LABELS[order.status]}
                </span>
            </div>
            <p className="mt-1 text-sm text-muted">Placed {new Date(order.created_at).toLocaleString()}</p>

            <div className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_320px]">
                <div className="flex flex-col gap-6">
                    <div className="neu rounded-[16px] p-6">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Customer</p>
                        <p className="mt-2 text-sm text-ink">{order.customer_name}</p>
                        <p className="text-sm text-muted">{order.customer_email}</p>
                        {order.customer_phone && <p className="text-sm text-muted">{order.customer_phone}</p>}
                        {order.client && (
                            <Link
                                href={`/portal/admin/clients/${order.client.id}`}
                                className="mt-2 inline-block text-sm text-accent hover:underline"
                            >
                                {order.client.name} →
                            </Link>
                        )}
                    </div>

                    <div className="neu rounded-[16px] p-6">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Purchase</p>
                        <div className="mt-3 flex flex-col divide-y divide-divider">
                            {order.items?.map((item) => (
                                <div key={item.id} className="flex items-center justify-between gap-4 py-3">
                                    <div className="min-w-0">
                                        <p className="text-sm font-medium text-ink">{item.product_name}</p>
                                        <p className="text-xs text-dim">
                                            {item.quantity} × {formatPrice(item.unit_price, currency)}
                                        </p>
                                    </div>
                                    <p className="text-sm font-medium text-ink">
                                        {formatPrice(item.subtotal, currency)}
                                    </p>
                                </div>
                            ))}
                        </div>
                        <div className="mt-3 flex flex-col gap-1 border-t border-divider pt-3 text-sm">
                            <div className="flex justify-between text-muted">
                                <span>Subtotal</span>
                                <span>{formatPrice(order.subtotal, currency)}</span>
                            </div>
                            {Number(order.discount_total) > 0 && (
                                <div className="flex justify-between text-muted">
                                    <span>Discount</span>
                                    <span>-{formatPrice(order.discount_total, currency)}</span>
                                </div>
                            )}
                            <div className="flex justify-between font-medium text-ink">
                                <span>Total</span>
                                <span>{formatPrice(order.total, currency)}</span>
                            </div>
                        </div>
                    </div>

                    <div className="neu rounded-[16px] p-6">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Payment</p>
                        {(order.payments ?? []).length === 0 && (
                            <p className="mt-2 text-sm text-muted">No payment attempts recorded.</p>
                        )}
                        <div className="mt-3 flex flex-col divide-y divide-divider">
                            {order.payments?.map((payment) => (
                                <div
                                    key={payment.id}
                                    className="flex items-center justify-between gap-4 py-3"
                                >
                                    <div className="min-w-0">
                                        <p className="text-sm text-ink">
                                            {payment.provider} · {payment.reference}
                                        </p>
                                        <p className="text-xs text-dim">
                                            {new Date(payment.created_at).toLocaleString()}
                                        </p>
                                    </div>
                                    <span
                                        className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ${PAYMENT_STATUS_STYLES[payment.status]}`}
                                    >
                                        {PAYMENT_STATUS_LABELS[payment.status]}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                <form onSubmit={submit} className="neu flex h-fit flex-col gap-4 rounded-[16px] p-6">
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">Order status</p>
                    <Field label="Status" htmlFor="status">
                        <select
                            id="status"
                            className={inputClasses}
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value as OrderStatus)}
                        >
                            {ORDER_STATUSES.map((status) => (
                                <option key={status} value={status}>
                                    {ORDER_STATUS_LABELS[status]}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Notes (optional)" htmlFor="notes">
                        <textarea
                            id="notes"
                            rows={3}
                            className={`${inputClasses} resize-none`}
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                        />
                    </Field>
                    <Button type="submit" disabled={processing} className="mt-1">
                        Save
                    </Button>
                </form>
            </div>
        </PortalLayout>
    );
}
