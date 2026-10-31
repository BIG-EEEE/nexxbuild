import { Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Lock, Package } from 'lucide-react';
import { type FormEvent } from 'react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { formatPrice } from '@/lib/formatPrice';
import { type CartLine, type PricingCurrency } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function Checkout({
    items,
    subtotal,
    currency,
    paymentsEnabled,
    customer,
}: {
    items: CartLine[];
    subtotal: string;
    currency: PricingCurrency | null;
    paymentsEnabled: boolean;
    customer: { name?: string | null; email?: string | null } | null;
}) {
    const { props } = usePage<{ flash?: { error?: string } }>();

    const { data, setData, post, processing, errors } = useForm({
        customer_name: customer?.name ?? '',
        customer_email: customer?.email ?? '',
        customer_phone: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/checkout');
    }

    return (
        <PublicLayout>
            <Seo title="Checkout" path="/checkout" robots="noindex" />

            <section className="mx-auto max-w-4xl px-5 py-12 lg:py-16">
                <Link
                    href="/cart"
                    className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                >
                    <ArrowLeft size={14} />
                    Back to cart
                </Link>

                {props.flash?.error && (
                    <p className="mt-4 rounded-[12px] bg-red-500/10 p-4 text-sm text-red-500">
                        {props.flash.error}
                    </p>
                )}

                {!paymentsEnabled && (
                    <p className="mt-4 rounded-[12px] bg-amber-500/10 p-4 text-sm text-amber-600">
                        Purchasing isn&apos;t available right now — please check back shortly, or{' '}
                        <Link href="/contact" className="underline">
                            get in touch
                        </Link>
                        .
                    </p>
                )}

                <div className="mt-6 overflow-hidden rounded-[20px] border border-divider bg-surface shadow-sm lg:grid lg:grid-cols-5">
                    <div className="border-b border-divider bg-canvas/60 p-7 lg:col-span-2 lg:border-b-0 lg:border-r">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Order summary
                        </p>
                        <div className="mt-4 flex flex-col divide-y divide-divider">
                            {items.map((line) => (
                                <div key={line.product.slug} className="flex items-center gap-3 py-3">
                                    <div className="h-12 w-12 shrink-0 overflow-hidden rounded-[10px] bg-surface">
                                        {line.product.featured_image ? (
                                            <img
                                                src={line.product.featured_image}
                                                alt=""
                                                className="h-full w-full object-cover"
                                            />
                                        ) : (
                                            <div className="flex h-full w-full items-center justify-center">
                                                <Package size={14} className="text-dim" strokeWidth={1.5} />
                                            </div>
                                        )}
                                    </div>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium text-ink">
                                            {line.product.name}
                                        </p>
                                        <p className="text-xs text-dim">Qty {line.quantity}</p>
                                    </div>
                                    <p className="shrink-0 text-sm font-medium text-ink">
                                        {formatPrice(line.subtotal, line.product.currency)}
                                    </p>
                                </div>
                            ))}
                        </div>
                        <div className="mt-4 flex items-center justify-between border-t border-divider pt-4">
                            <span className="text-sm font-semibold text-ink">Total</span>
                            <span className="font-display text-xl font-semibold tracking-tight text-ink">
                                {currency ? formatPrice(subtotal, currency) : subtotal}
                            </span>
                        </div>
                    </div>

                    <div className="p-7 lg:col-span-3">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Your details
                        </p>
                        <form onSubmit={submit} className="mt-4 flex flex-col gap-4">
                            <Field label="Full name" htmlFor="customer_name" error={errors.customer_name}>
                                <Input
                                    id="customer_name"
                                    className={inputClasses}
                                    value={data.customer_name}
                                    onChange={(e) => setData('customer_name', e.target.value)}
                                    required
                                />
                            </Field>
                            <Field label="Email" htmlFor="customer_email" error={errors.customer_email}>
                                <Input
                                    id="customer_email"
                                    type="email"
                                    className={inputClasses}
                                    value={data.customer_email}
                                    onChange={(e) => setData('customer_email', e.target.value)}
                                    required
                                />
                            </Field>
                            <Field
                                label="Phone (optional)"
                                htmlFor="customer_phone"
                                error={errors.customer_phone}
                            >
                                <Input
                                    id="customer_phone"
                                    className={inputClasses}
                                    value={data.customer_phone}
                                    onChange={(e) => setData('customer_phone', e.target.value)}
                                />
                            </Field>

                            <Button
                                type="submit"
                                size="lg"
                                disabled={processing || !paymentsEnabled}
                                className="mt-2 w-full justify-center"
                            >
                                {currency ? `Pay ${formatPrice(subtotal, currency)}` : 'Continue to payment'}
                            </Button>
                            <p className="flex items-center justify-center gap-1.5 text-center text-xs text-dim">
                                <Lock size={11} />
                                Securely redirected to Paystack to complete payment.
                            </p>
                        </form>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
