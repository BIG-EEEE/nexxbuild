import { useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { type PricingCurrency, type PricingSetting } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const ALL_CURRENCIES: PricingCurrency[] = ['GHS', 'USD', 'EUR', 'GBP'];

type MinimalFaq = { id: number; question: string };

export function SettingsTab({ settings, faqs }: { settings: PricingSetting; faqs: MinimalFaq[] }) {
    const { data, setData, put, processing, errors } = useForm({
        hero_eyebrow: settings.hero_eyebrow ?? '',
        hero_heading: settings.hero_heading ?? '',
        hero_subtext: settings.hero_subtext ?? '',
        decision_heading: settings.decision_heading ?? '',
        decision_copy: settings.decision_copy ?? '',
        custom_heading: settings.custom_heading ?? '',
        custom_copy: settings.custom_copy ?? '',
        custom_cta_label: settings.custom_cta_label ?? '',
        custom_cta_href: settings.custom_cta_href ?? '',
        faq_ids: settings.faq_ids ?? ([] as number[]),
        default_currency: settings.default_currency,
        enabled_currencies: settings.enabled_currencies,
        seo: {
            title: settings.seo?.title ?? '',
            description: settings.seo?.description ?? '',
            og_image: settings.seo?.og_image ?? '',
            robots: settings.seo?.robots ?? '',
        },
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/pricing/settings');
    }

    function toggleCurrency(currency: PricingCurrency) {
        const next = data.enabled_currencies.includes(currency)
            ? data.enabled_currencies.filter((c) => c !== currency)
            : [...data.enabled_currencies, currency];
        setData('enabled_currencies', next);
    }

    function toggleFaq(id: number) {
        setData(
            'faq_ids',
            data.faq_ids.includes(id) ? data.faq_ids.filter((f) => f !== id) : [...data.faq_ids, id],
        );
    }

    return (
        <form onSubmit={submit} className="flex flex-col gap-6">
            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">Hero</p>
                <Field label="Eyebrow" htmlFor="ps_eyebrow" error={errors.hero_eyebrow}>
                    <Input
                        id="ps_eyebrow"
                        className={inputClasses}
                        value={data.hero_eyebrow}
                        onChange={(e) => setData('hero_eyebrow', e.target.value)}
                    />
                </Field>
                <Field label="Heading" htmlFor="ps_heading" error={errors.hero_heading}>
                    <Input
                        id="ps_heading"
                        className={inputClasses}
                        value={data.hero_heading}
                        onChange={(e) => setData('hero_heading', e.target.value)}
                    />
                </Field>
                <Field label="Subtext" htmlFor="ps_subtext" error={errors.hero_subtext}>
                    <textarea
                        id="ps_subtext"
                        rows={2}
                        className={`${inputClasses} resize-none`}
                        value={data.hero_subtext}
                        onChange={(e) => setData('hero_subtext', e.target.value)}
                    />
                </Field>
            </div>

            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                    &quot;Not sure what you need?&quot; section
                </p>
                <Field label="Heading" htmlFor="ps_decision_heading" error={errors.decision_heading}>
                    <Input
                        id="ps_decision_heading"
                        className={inputClasses}
                        value={data.decision_heading}
                        onChange={(e) => setData('decision_heading', e.target.value)}
                    />
                </Field>
                <Field label="Copy" htmlFor="ps_decision_copy" error={errors.decision_copy}>
                    <textarea
                        id="ps_decision_copy"
                        rows={2}
                        className={`${inputClasses} resize-none`}
                        value={data.decision_copy}
                        onChange={(e) => setData('decision_copy', e.target.value)}
                    />
                </Field>
            </div>

            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                    Custom project section
                </p>
                <Field label="Heading" htmlFor="ps_custom_heading" error={errors.custom_heading}>
                    <Input
                        id="ps_custom_heading"
                        className={inputClasses}
                        value={data.custom_heading}
                        onChange={(e) => setData('custom_heading', e.target.value)}
                    />
                </Field>
                <Field label="Copy" htmlFor="ps_custom_copy" error={errors.custom_copy}>
                    <textarea
                        id="ps_custom_copy"
                        rows={2}
                        className={`${inputClasses} resize-none`}
                        value={data.custom_copy}
                        onChange={(e) => setData('custom_copy', e.target.value)}
                    />
                </Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Button label" htmlFor="ps_custom_cta_label" error={errors.custom_cta_label}>
                        <Input
                            id="ps_custom_cta_label"
                            className={inputClasses}
                            value={data.custom_cta_label}
                            onChange={(e) => setData('custom_cta_label', e.target.value)}
                        />
                    </Field>
                    <Field label="Button link" htmlFor="ps_custom_cta_href" error={errors.custom_cta_href}>
                        <Input
                            id="ps_custom_cta_href"
                            className={inputClasses}
                            value={data.custom_cta_href}
                            onChange={(e) => setData('custom_cta_href', e.target.value)}
                        />
                    </Field>
                </div>
            </div>

            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">Currency</p>
                <Field label="Default currency" htmlFor="ps_default_currency">
                    <select
                        id="ps_default_currency"
                        className={inputClasses}
                        value={data.default_currency}
                        onChange={(e) => setData('default_currency', e.target.value as PricingCurrency)}
                    >
                        {ALL_CURRENCIES.map((c) => (
                            <option key={c} value={c}>
                                {c}
                            </option>
                        ))}
                    </select>
                </Field>
                <div>
                    <p className="mb-2 text-sm font-medium text-ink">
                        Enabled currencies (shown to visitors)
                    </p>
                    <div className="flex flex-wrap gap-2">
                        {ALL_CURRENCIES.map((currency) => {
                            const active = data.enabled_currencies.includes(currency);
                            return (
                                <button
                                    key={currency}
                                    type="button"
                                    onClick={() => toggleCurrency(currency)}
                                    className={`rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                                        active
                                            ? 'border-accent bg-accent/10 text-accent'
                                            : 'border-divider text-muted hover:text-ink'
                                    }`}
                                >
                                    {currency}
                                </button>
                            );
                        })}
                    </div>
                    {errors.enabled_currencies && (
                        <p className="mt-1.5 text-xs text-red-500">{errors.enabled_currencies}</p>
                    )}
                </div>
            </div>

            <div className="neu flex flex-col gap-4 rounded-[16px] p-7">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">Pricing FAQs</p>
                <p className="text-sm text-muted">
                    Optional — leave empty to show no FAQ section on /pricing.
                </p>
                {faqs.length === 0 ? (
                    <p className="text-sm text-muted">
                        No global FAQs yet — add some from the FAQs manager first.
                    </p>
                ) : (
                    <div className="flex flex-wrap gap-2">
                        {faqs.map((faq) => {
                            const active = data.faq_ids.includes(faq.id);
                            return (
                                <button
                                    key={faq.id}
                                    type="button"
                                    onClick={() => toggleFaq(faq.id)}
                                    className={`rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                                        active
                                            ? 'border-accent bg-accent/10 text-accent'
                                            : 'border-divider text-muted hover:text-ink'
                                    }`}
                                >
                                    {faq.question}
                                </button>
                            );
                        })}
                    </div>
                )}
            </div>

            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">SEO</p>
                <Field label="Title override (optional)" htmlFor="ps_seo_title">
                    <Input
                        id="ps_seo_title"
                        className={inputClasses}
                        value={data.seo.title}
                        onChange={(e) => setData('seo', { ...data.seo, title: e.target.value })}
                    />
                </Field>
                <Field label="Description override (optional)" htmlFor="ps_seo_description">
                    <textarea
                        id="ps_seo_description"
                        rows={2}
                        className={`${inputClasses} resize-none`}
                        value={data.seo.description}
                        onChange={(e) => setData('seo', { ...data.seo, description: e.target.value })}
                    />
                </Field>
            </div>

            <Button type="submit" disabled={processing}>
                Save pricing settings
            </Button>
        </form>
    );
}
