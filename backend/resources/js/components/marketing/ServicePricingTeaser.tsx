import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Reveal } from '@/components/marketing/Reveal';
import { formatPrice } from '@/lib/formatPrice';
import { type PricingPlan } from '@/types/models';

/**
 * "Starting from…" / "View packages" / "Custom project" depending on what's
 * actually linked to this service (M7 §11) — never a hardcoded claim.
 */
export function ServicePricingTeaser({ plans }: { plans: PricingPlan[] }) {
    const withPrices = plans.filter(
        (p) => p.price_display_mode !== 'custom_quote' && p.prices && p.prices.length > 0,
    );
    const cheapest = withPrices
        .map((plan) => plan.prices!.find((price) => price.currency === 'GHS') ?? plan.prices![0])
        .sort((a, b) => Number(a.amount) - Number(b.amount))[0];

    return (
        <Reveal delay={80} className="flex justify-center">
            <Link
                href="/pricing"
                className="neu-subtle inline-flex items-center gap-2 rounded-full bg-canvas px-5 py-2 text-sm font-medium text-ink transition-colors hover:text-accent"
            >
                {plans.length === 0 ? (
                    <>Custom-quoted project</>
                ) : cheapest ? (
                    <>Starting from {formatPrice(cheapest.amount, cheapest.currency)}</>
                ) : (
                    <>View packages</>
                )}
                <ArrowRight size={14} />
            </Link>
        </Reveal>
    );
}
