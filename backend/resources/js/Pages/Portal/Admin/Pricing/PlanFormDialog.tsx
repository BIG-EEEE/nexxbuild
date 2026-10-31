import { useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { SlugField } from '@/components/ui/slug-field';
import { MediaPicker } from '@/components/media/MediaPicker';
import {
    type PricingCategory,
    type PricingCurrency,
    type PricingPlan,
    type PriceDisplayMode,
} from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const DISPLAY_MODES: { value: PriceDisplayMode; label: string }[] = [
    { value: 'fixed', label: 'Fixed price' },
    { value: 'starting_from', label: 'Starting from' },
    { value: 'custom_quote', label: 'Custom quote (no price shown)' },
];

type MinimalService = { id: number; name: string };
type MinimalProject = { id: number; name: string; slug: string };

export function PlanFormDialog({
    open,
    onOpenChange,
    plan,
    categories,
    services,
    projects,
    currencies,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    plan: PricingPlan | null;
    categories: PricingCategory[];
    services: MinimalService[];
    projects: MinimalProject[];
    currencies: PricingCurrency[];
}) {
    const priceFor = (currency: PricingCurrency) =>
        plan?.prices?.find((p) => p.currency === currency)?.amount ?? '';

    const { data, setData, post, put, processing, errors, transform } = useForm({
        pricing_category_id: plan?.pricing_category_id ?? ('' as number | ''),
        project_id: plan?.project_id ?? ('' as number | ''),
        slug: plan?.slug ?? '',
        name: plan?.name ?? '',
        eyebrow: plan?.eyebrow ?? '',
        short_description: plan?.short_description ?? '',
        long_description: plan?.long_description ?? '',
        price_display_mode: plan?.price_display_mode ?? ('fixed' as PriceDisplayMode),
        billing_label: plan?.billing_label ?? '',
        cta_label: plan?.cta_label ?? '',
        cta_url: plan?.cta_url ?? '/contact',
        is_featured: plan?.is_featured ?? false,
        is_active: plan?.is_active ?? true,
        note: plan?.note ?? '',
        delivery_timeframe: plan?.delivery_timeframe ?? '',
        revisions_info: plan?.revisions_info ?? '',
        suitability_text: plan?.suitability_text ?? '',
        image_path: plan?.image_path ?? '',
        service_ids: plan?.services?.map((s) => s.id) ?? ([] as number[]),
        prices: currencies.map((currency) => ({ currency, amount: priceFor(currency) })),
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        transform((current) => ({
            ...current,
            prices: current.prices.filter((p) => p.amount !== '' && p.amount !== null),
        }));

        if (plan) {
            put(`/portal/admin/pricing-plans/${plan.id}`, { onSuccess: () => onOpenChange(false) });
        } else {
            post('/portal/admin/pricing-plans', { onSuccess: () => onOpenChange(false) });
        }
    }

    function toggleService(id: number) {
        setData(
            'service_ids',
            data.service_ids.includes(id)
                ? data.service_ids.filter((s) => s !== id)
                : [...data.service_ids, id],
        );
    }

    function setPrice(currency: PricingCurrency, amount: string) {
        setData(
            'prices',
            data.prices.map((p) => (p.currency === currency ? { ...p, amount } : p)),
        );
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent size="lg">
                <DialogHeader>
                    <DialogTitle>{plan ? `Edit ${plan.name}` : 'New pricing plan'}</DialogTitle>
                </DialogHeader>

                <form onSubmit={submit} className="flex flex-col gap-5">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Name" htmlFor="pp_name" error={errors.name}>
                            <Input
                                id="pp_name"
                                className={inputClasses}
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                            />
                        </Field>
                        <SlugField
                            source={data.name}
                            value={data.slug}
                            onChange={(slug) => setData('slug', slug)}
                            error={errors.slug}
                            htmlFor="pp_slug"
                        />
                        <Field label="Category" htmlFor="pp_category">
                            <select
                                id="pp_category"
                                className={inputClasses}
                                value={data.pricing_category_id}
                                onChange={(e) =>
                                    setData(
                                        'pricing_category_id',
                                        e.target.value ? Number(e.target.value) : '',
                                    )
                                }
                            >
                                <option value="">Uncategorized</option>
                                {categories.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Eyebrow / badge (optional)" htmlFor="pp_eyebrow" error={errors.eyebrow}>
                            <Input
                                id="pp_eyebrow"
                                className={inputClasses}
                                value={data.eyebrow}
                                onChange={(e) => setData('eyebrow', e.target.value)}
                                placeholder="Most popular"
                            />
                        </Field>
                    </div>

                    <Field label="Short description" htmlFor="pp_short" error={errors.short_description}>
                        <Input
                            id="pp_short"
                            className={inputClasses}
                            value={data.short_description}
                            onChange={(e) => setData('short_description', e.target.value)}
                            placeholder="Who this plan is for, in one line"
                        />
                    </Field>
                    <Field
                        label="Long description (optional)"
                        htmlFor="pp_long"
                        error={errors.long_description}
                    >
                        <textarea
                            id="pp_long"
                            rows={3}
                            className={`${inputClasses} resize-none`}
                            value={data.long_description}
                            onChange={(e) => setData('long_description', e.target.value)}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Price display" htmlFor="pp_mode">
                            <select
                                id="pp_mode"
                                className={inputClasses}
                                value={data.price_display_mode}
                                onChange={(e) =>
                                    setData('price_display_mode', e.target.value as PriceDisplayMode)
                                }
                            >
                                {DISPLAY_MODES.map((m) => (
                                    <option key={m.value} value={m.value}>
                                        {m.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            label="Billing label (optional)"
                            htmlFor="pp_billing"
                            error={errors.billing_label}
                        >
                            <Input
                                id="pp_billing"
                                className={inputClasses}
                                value={data.billing_label}
                                onChange={(e) => setData('billing_label', e.target.value)}
                                placeholder="one-time, /mo, per project…"
                            />
                        </Field>
                    </div>

                    {data.price_display_mode !== 'custom_quote' && (
                        <div>
                            <p className="mb-2 text-sm font-medium text-ink">Price per currency</p>
                            <div className="grid gap-3 sm:grid-cols-4">
                                {currencies.map((currency) => (
                                    <Field key={currency} label={currency} htmlFor={`pp_price_${currency}`}>
                                        <Input
                                            id={`pp_price_${currency}`}
                                            type="number"
                                            step="0.01"
                                            min={0}
                                            className={inputClasses}
                                            value={
                                                data.prices.find((p) => p.currency === currency)?.amount ?? ''
                                            }
                                            onChange={(e) => setPrice(currency, e.target.value)}
                                        />
                                    </Field>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="CTA label" htmlFor="pp_cta_label" error={errors.cta_label}>
                            <Input
                                id="pp_cta_label"
                                className={inputClasses}
                                value={data.cta_label}
                                onChange={(e) => setData('cta_label', e.target.value)}
                            />
                        </Field>
                        <Field label="CTA link" htmlFor="pp_cta_url" error={errors.cta_url}>
                            <Input
                                id="pp_cta_url"
                                className={inputClasses}
                                value={data.cta_url}
                                onChange={(e) => setData('cta_url', e.target.value)}
                            />
                        </Field>
                        <Field
                            label="Delivery timeframe (optional)"
                            htmlFor="pp_delivery"
                            error={errors.delivery_timeframe}
                        >
                            <Input
                                id="pp_delivery"
                                className={inputClasses}
                                value={data.delivery_timeframe}
                                onChange={(e) => setData('delivery_timeframe', e.target.value)}
                                placeholder="2-3 weeks"
                            />
                        </Field>
                        <Field
                            label="Revisions (optional)"
                            htmlFor="pp_revisions"
                            error={errors.revisions_info}
                        >
                            <Input
                                id="pp_revisions"
                                className={inputClasses}
                                value={data.revisions_info}
                                onChange={(e) => setData('revisions_info', e.target.value)}
                                placeholder="2 rounds included"
                            />
                        </Field>
                    </div>

                    <Field label="Note (optional, small print)" htmlFor="pp_note" error={errors.note}>
                        <Input
                            id="pp_note"
                            className={inputClasses}
                            value={data.note}
                            onChange={(e) => setData('note', e.target.value)}
                        />
                    </Field>
                    <Field
                        label="Who this is for (optional)"
                        htmlFor="pp_suitability"
                        error={errors.suitability_text}
                    >
                        <textarea
                            id="pp_suitability"
                            rows={2}
                            className={`${inputClasses} resize-none`}
                            value={data.suitability_text}
                            onChange={(e) => setData('suitability_text', e.target.value)}
                        />
                    </Field>

                    <MediaPicker
                        label="Image (optional)"
                        value={data.image_path}
                        onChange={(path) => setData('image_path', path)}
                        error={errors.image_path}
                    />

                    <Field label="Related portfolio project (optional)" htmlFor="pp_project">
                        <select
                            id="pp_project"
                            className={inputClasses}
                            value={data.project_id}
                            onChange={(e) =>
                                setData('project_id', e.target.value ? Number(e.target.value) : '')
                            }
                        >
                            <option value="">None</option>
                            {projects.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </select>
                    </Field>

                    <div>
                        <p className="mb-2 text-sm font-medium text-ink">Related services</p>
                        <div className="flex flex-wrap gap-2">
                            {services.map((service) => {
                                const active = data.service_ids.includes(service.id);
                                return (
                                    <button
                                        key={service.id}
                                        type="button"
                                        onClick={() => toggleService(service.id)}
                                        className={`rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                                            active
                                                ? 'border-accent bg-accent/10 text-accent'
                                                : 'border-divider text-muted hover:text-ink'
                                        }`}
                                    >
                                        {service.name}
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-5">
                        <label className="flex items-center gap-2.5 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={data.is_featured}
                                onChange={(e) => setData('is_featured', e.target.checked)}
                                className="h-4 w-4 rounded border-divider accent-accent"
                            />
                            Featured / recommended plan
                        </label>
                        <label className="flex items-center gap-2.5 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(e) => setData('is_active', e.target.checked)}
                                className="h-4 w-4 rounded border-divider accent-accent"
                            />
                            Active (visible on /pricing)
                        </label>
                    </div>

                    <Button type="submit" disabled={processing} className="justify-center">
                        {plan ? 'Save plan' : 'Create plan'}
                    </Button>
                    {!plan && (
                        <p className="text-center text-xs text-dim">
                            Feature assignments and further edits are available after the plan is created.
                        </p>
                    )}
                </form>
            </DialogContent>
        </Dialog>
    );
}
