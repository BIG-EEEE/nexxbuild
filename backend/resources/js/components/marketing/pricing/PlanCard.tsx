import { Link } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { Reveal } from '@/components/marketing/Reveal';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/formatPrice';
import { type PricingCurrency, type PricingPlan } from '@/types/models';

export function PlanCard({
    plan,
    currency,
    delay = 0,
}: {
    plan: PricingPlan;
    currency: PricingCurrency;
    delay?: number;
}) {
    const price = plan.prices?.find((p) => p.currency === currency);
    const includedFeatures = (plan.features ?? []).filter((f) => f.pivot?.is_included !== false);
    const ctaHref = plan.cta_url || `/contact?plan=${plan.slug}`;
    const isExternalCta = ctaHref.startsWith('http');

    return (
        <Reveal delay={delay} className="h-full">
            <div
                className={`neu relative flex h-full flex-col rounded-[20px] p-7 ${
                    plan.is_featured ? 'border-2 border-accent' : ''
                }`}
            >
                {plan.eyebrow && (
                    <span className="absolute -top-3 left-7 rounded-full bg-accent px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-accent-ink">
                        {plan.eyebrow}
                    </span>
                )}

                <p className="font-display text-xl font-semibold tracking-tight">{plan.name}</p>
                {plan.short_description && (
                    <p className="mt-1.5 text-sm text-muted">{plan.short_description}</p>
                )}

                <div className="mt-6">
                    {plan.price_display_mode === 'custom_quote' ? (
                        <p className="font-display text-2xl font-semibold tracking-tight">Custom quote</p>
                    ) : (
                        <div className="flex items-baseline gap-1.5">
                            {plan.price_display_mode === 'starting_from' && (
                                <span className="text-sm text-muted">From</span>
                            )}
                            <span className="font-display text-4xl font-semibold tracking-tight">
                                {price ? formatPrice(price.amount, currency) : '—'}
                            </span>
                            {plan.billing_label && (
                                <span className="text-sm text-muted">{plan.billing_label}</span>
                            )}
                        </div>
                    )}
                    {plan.note && <p className="mt-1.5 text-xs text-dim">{plan.note}</p>}
                </div>

                {(plan.delivery_timeframe || plan.revisions_info) && (
                    <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-dim">
                        {plan.delivery_timeframe && <span>{plan.delivery_timeframe}</span>}
                        {plan.revisions_info && <span>{plan.revisions_info}</span>}
                    </div>
                )}

                <div className="mt-6 h-px bg-divider" />

                {includedFeatures.length > 0 && (
                    <ul className="mt-6 flex-1 space-y-3">
                        {includedFeatures.map((feature) => (
                            <li key={feature.id} className="flex items-start gap-2.5 text-sm text-ink">
                                <Check size={15} className="mt-0.5 shrink-0 text-accent" />
                                <span>
                                    {feature.name}
                                    {feature.pivot?.value_override && (
                                        <span className="text-muted"> — {feature.pivot.value_override}</span>
                                    )}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}

                {plan.suitability_text && (
                    <p className="mt-6 text-xs leading-relaxed text-dim">{plan.suitability_text}</p>
                )}

                {plan.project && (
                    <Link
                        href={`/work/${plan.project.slug}`}
                        className="mt-4 inline-flex items-center gap-1 text-xs font-medium text-accent hover:underline"
                    >
                        See it in action — {plan.project.name}
                    </Link>
                )}

                <Button
                    asChild
                    variant={plan.is_featured ? 'primary' : 'secondary'}
                    className="mt-8 w-full justify-center"
                >
                    {isExternalCta ? (
                        <a href={ctaHref} target="_blank" rel="noopener noreferrer">
                            {plan.cta_label || 'Get started'}
                        </a>
                    ) : (
                        <Link href={ctaHref}>{plan.cta_label || 'Get started'}</Link>
                    )}
                </Button>
            </div>
        </Reveal>
    );
}
