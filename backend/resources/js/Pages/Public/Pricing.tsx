import { Link } from '@inertiajs/react';
import { ArrowRight, ChevronDown } from 'lucide-react';
import { useState } from 'react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { Faq } from '@/components/marketing/Faq';
import { Button } from '@/components/ui/button';
import { PlanCard } from '@/components/marketing/pricing/PlanCard';
import { ComparisonTable } from '@/components/marketing/pricing/ComparisonTable';
import {
    type Faq as FaqItem,
    type PricingCategory,
    type PricingCurrency,
    type PricingPlan,
    type PricingSetting,
} from '@/types/models';

export default function Pricing({
    seo,
    settings,
    categories,
    plans,
    faqs,
}: {
    seo: {
        title: string | null;
        description: string | null;
        path: string;
        canonical: string | null;
        image: string | null;
        robots: string;
    };
    settings: PricingSetting;
    categories: PricingCategory[];
    plans: PricingPlan[];
    faqs: FaqItem[];
}) {
    const enabledCurrencies =
        settings.enabled_currencies.length > 0 ? settings.enabled_currencies : ['GHS' as PricingCurrency];
    const [currency, setCurrency] = useState<PricingCurrency>(
        enabledCurrencies.includes(settings.default_currency)
            ? settings.default_currency
            : enabledCurrencies[0],
    );
    const [activeCategory, setActiveCategory] = useState<number | null>(null);
    const [compareOpen, setCompareOpen] = useState(false);

    const filteredPlans =
        activeCategory === null ? plans : plans.filter((p) => p.pricing_category_id === activeCategory);

    return (
        <PublicLayout>
            <Seo
                title={seo.title || 'Pricing'}
                description={seo.description}
                path="/pricing"
                canonical={seo.canonical}
                image={seo.image}
                robots={seo.robots}
            />

            <section className="mx-auto w-full px-5 pb-8 pt-16 text-center sm:px-6 lg:max-w-[85vw] lg:pt-24">
                {settings.hero_eyebrow && (
                    <Reveal className="flex justify-center">
                        <span className="neu-subtle inline-flex items-center rounded-full bg-canvas px-4 py-1.5 text-xs font-medium text-accent">
                            {settings.hero_eyebrow}
                        </span>
                    </Reveal>
                )}
                <Reveal delay={80}>
                    <h1 className="mt-6 font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        {settings.hero_heading || 'Pricing'}
                    </h1>
                </Reveal>
                {settings.hero_subtext && (
                    <Reveal delay={140}>
                        <p className="mx-auto mt-5 max-w-xl text-lg leading-relaxed text-muted">
                            {settings.hero_subtext}
                        </p>
                    </Reveal>
                )}
            </section>

            {plans.length === 0 ? (
                <section className="mx-auto w-full px-5 pb-20 sm:px-6 lg:max-w-[85vw]">
                    <Reveal>
                        <div className="neu rounded-[24px] bg-surface px-8 py-16 text-center">
                            <p className="font-display text-xl font-semibold tracking-tight">
                                Packages are being finalized.
                            </p>
                            <p className="mx-auto mt-3 max-w-md text-muted">
                                Tell us what you&apos;re building and we&apos;ll come back with an honest,
                                specific quote — no generic package needed to start that conversation.
                            </p>
                            <Button asChild className="mt-6">
                                <Link href="/contact">
                                    Start a conversation
                                    <ArrowRight size={16} />
                                </Link>
                            </Button>
                        </div>
                    </Reveal>
                </section>
            ) : (
                <section className="mx-auto w-full px-5 pb-16 sm:px-6 lg:max-w-[85vw]">
                    <Reveal>
                        <div className="flex flex-col items-center gap-4 sm:flex-row sm:justify-between">
                            {categories.length > 1 ? (
                                <div className="flex flex-wrap justify-center gap-2">
                                    <button
                                        type="button"
                                        onClick={() => setActiveCategory(null)}
                                        className={`rounded-full border px-4 py-1.5 text-sm transition-colors ${
                                            activeCategory === null
                                                ? 'border-accent bg-accent/10 text-accent'
                                                : 'border-divider text-muted hover:text-ink'
                                        }`}
                                    >
                                        All
                                    </button>
                                    {categories.map((category) => (
                                        <button
                                            key={category.id}
                                            type="button"
                                            onClick={() => setActiveCategory(category.id)}
                                            className={`rounded-full border px-4 py-1.5 text-sm transition-colors ${
                                                activeCategory === category.id
                                                    ? 'border-accent bg-accent/10 text-accent'
                                                    : 'border-divider text-muted hover:text-ink'
                                            }`}
                                        >
                                            {category.name}
                                        </button>
                                    ))}
                                </div>
                            ) : (
                                <span />
                            )}

                            {enabledCurrencies.length > 1 && (
                                <div className="flex items-center gap-1 rounded-full border border-divider p-1">
                                    {enabledCurrencies.map((c) => (
                                        <button
                                            key={c}
                                            type="button"
                                            onClick={() => setCurrency(c)}
                                            className={`rounded-full px-3 py-1.5 text-xs font-medium transition-colors ${
                                                currency === c
                                                    ? 'bg-accent text-accent-ink'
                                                    : 'text-muted hover:text-ink'
                                            }`}
                                        >
                                            {c}
                                        </button>
                                    ))}
                                </div>
                            )}
                        </div>
                    </Reveal>

                    <div className="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {filteredPlans.map((plan, i) => (
                            <PlanCard key={plan.id} plan={plan} currency={currency} delay={i * 60} />
                        ))}
                    </div>

                    <div className="mt-10 text-center">
                        <button
                            type="button"
                            onClick={() => setCompareOpen((open) => !open)}
                            aria-expanded={compareOpen}
                            className="inline-flex items-center gap-2 rounded-full border border-divider px-5 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-surface"
                        >
                            {compareOpen ? 'Hide full comparison' : 'Compare all features'}
                            <ChevronDown
                                size={16}
                                className={`transition-transform ${compareOpen ? 'rotate-180' : ''}`}
                            />
                        </button>
                    </div>

                    {compareOpen && (
                        <div className="mt-6">
                            <ComparisonTable plans={filteredPlans} />
                        </div>
                    )}
                </section>
            )}

            {(settings.decision_heading || settings.decision_copy) && (
                <section className="border-t border-divider bg-surface/40">
                    <div className="mx-auto w-full px-5 py-16 text-center sm:px-6 lg:max-w-[85vw] lg:py-20">
                        <Reveal>
                            <h2 className="font-display text-2xl font-semibold tracking-tight sm:text-3xl">
                                {settings.decision_heading}
                            </h2>
                        </Reveal>
                        {settings.decision_copy && (
                            <Reveal delay={80}>
                                <p className="mx-auto mt-4 max-w-2xl text-muted">{settings.decision_copy}</p>
                            </Reveal>
                        )}
                    </div>
                </section>
            )}

            {(settings.custom_heading || settings.custom_copy) && (
                <section className="border-t border-divider">
                    <div className="mx-auto w-full px-5 py-16 sm:px-6 lg:max-w-[85vw] lg:py-20">
                        <Reveal>
                            <div className="neu flex flex-col items-center gap-4 rounded-[24px] bg-surface px-8 py-12 text-center sm:px-12">
                                <h2 className="font-display text-2xl font-semibold tracking-tight sm:text-3xl">
                                    {settings.custom_heading}
                                </h2>
                                {settings.custom_copy && (
                                    <p className="max-w-xl text-muted">{settings.custom_copy}</p>
                                )}
                                <Button asChild className="mt-2">
                                    <Link href={settings.custom_cta_href || '/contact'}>
                                        {settings.custom_cta_label || 'Start a conversation'}
                                        <ArrowRight size={16} />
                                    </Link>
                                </Button>
                            </div>
                        </Reveal>
                    </div>
                </section>
            )}

            {faqs.length > 0 && (
                <section className="border-t border-divider">
                    <div className="mx-auto w-full px-5 py-16 sm:px-6 lg:max-w-[85vw] lg:py-20">
                        <Reveal>
                            <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                                Pricing questions
                            </h2>
                        </Reveal>
                        <Faq items={faqs} className="mt-8" />
                    </div>
                </section>
            )}
        </PublicLayout>
    );
}
