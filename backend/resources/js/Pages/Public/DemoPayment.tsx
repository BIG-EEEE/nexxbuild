import { Link } from '@inertiajs/react';
import { CheckCircle2, ShieldAlert, XCircle } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/formatPrice';
import { type PricingCurrency } from '@/types/models';

export default function DemoPayment({
    reference,
    amount,
    currency,
    confirmUrl,
    cancelUrl,
}: {
    reference: string;
    amount: string;
    currency: PricingCurrency;
    confirmUrl: string;
    cancelUrl: string;
}) {
    return (
        <PublicLayout>
            <Seo title="Demo payment" path="/checkout/demo-pay" robots="noindex" />

            <section className="mx-auto max-w-md px-5 py-16">
                <div className="overflow-hidden rounded-[20px] border border-divider bg-surface shadow-sm">
                    <div className="flex items-center gap-2 border-b border-divider bg-amber-500/10 px-6 py-3">
                        <ShieldAlert size={14} className="shrink-0 text-amber-600" />
                        <p className="min-w-0 text-xs font-medium text-amber-600">
                            Live demo — this simulates a payment provider. No card details are collected and
                            no real money moves.
                        </p>
                    </div>

                    <div className="p-7 text-center">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Amount due</p>
                        <p className="mt-2 font-display text-3xl font-semibold tracking-tight text-ink">
                            {formatPrice(amount, currency)}
                        </p>
                        <p className="mt-1 text-xs text-dim">Reference {reference}</p>

                        <div className="mt-8 flex flex-col gap-2.5">
                            <Button asChild size="lg" className="w-full justify-center gap-2">
                                <Link href={confirmUrl}>
                                    <CheckCircle2 size={16} />
                                    Simulate successful payment
                                </Link>
                            </Button>
                            <Button
                                asChild
                                variant="ghost"
                                size="lg"
                                className="w-full justify-center gap-2 text-muted"
                            >
                                <Link href={cancelUrl}>
                                    <XCircle size={16} />
                                    Cancel
                                </Link>
                            </Button>
                        </div>
                    </div>
                </div>
            </section>
        </PublicLayout>
    );
}
