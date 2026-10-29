import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, X } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { SlugField } from '@/components/ui/slug-field';
import { Input } from '@/components/ui/input';
import { MediaPicker } from '@/components/media/MediaPicker';
import { type Product, type ProductCategory, type ProductType } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const PRODUCT_TYPES: { value: ProductType; label: string }[] = [
    { value: 'digital', label: 'Digital product' },
    { value: 'service', label: 'Service' },
    { value: 'package', label: 'Package' },
];

const CURRENCIES = ['GHS', 'USD', 'EUR', 'GBP'] as const;

type MinimalPlan = { id: number; name: string };

export default function ProductForm({
    product,
    categories,
    pricingPlans,
}: {
    product?: Product;
    categories: ProductCategory[];
    pricingPlans: MinimalPlan[];
}) {
    const isEdit = Boolean(product);

    const { data, setData, post, put, processing, errors } = useForm({
        slug: product?.slug ?? '',
        name: product?.name ?? '',
        short_description: product?.short_description ?? '',
        description: product?.description ?? '',
        product_category_id: product?.product_category_id ?? ('' as number | ''),
        pricing_plan_id: product?.pricing_plan_id ?? ('' as number | ''),
        product_type: product?.product_type ?? 'digital',
        featured_image: product?.featured_image ?? '',
        gallery: product?.gallery ?? ([] as string[]),
        price: product?.price ?? '',
        sale_price: product?.sale_price ?? '',
        currency: product?.currency ?? 'GHS',
        is_active: product?.is_active ?? true,
        is_featured: product?.is_featured ?? false,
        purchase_enabled: product?.purchase_enabled ?? false,
        availability_note: product?.availability_note ?? '',
        order: product?.order ?? 0,
        seo: {
            title: product?.seo?.title ?? '',
            description: product?.seo?.description ?? '',
            canonical_url: product?.seo?.canonical_url ?? '',
            og_image: product?.seo?.og_image ?? '',
            robots: product?.seo?.robots ?? '',
        },
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (isEdit && product) {
            put(`/portal/admin/commerce/products/${product.slug}`);
        } else {
            post('/portal/admin/commerce/products');
        }
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/commerce/products"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Products
            </Link>
            <div className="mt-3 flex flex-wrap items-center justify-between gap-4">
                <h1 className="font-display text-2xl font-semibold tracking-tight">
                    {isEdit ? `Edit ${product?.name}` : 'New product'}
                </h1>
                <div className="flex items-center gap-4">
                    {isEdit && product && (
                        <Link href={`/shop/${product.slug}`} className="text-sm text-muted hover:text-ink">
                            View live →
                        </Link>
                    )}
                    <Button type="submit" form="product-form" disabled={processing}>
                        {isEdit ? 'Save changes' : 'Create product'}
                    </Button>
                </div>
            </div>

            <form
                id="product-form"
                onSubmit={submit}
                className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_380px] lg:items-start"
            >
                <div className="flex flex-col gap-6">
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field label="Name" htmlFor="name" error={errors.name}>
                            <Input
                                id="name"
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
                        />
                    </div>

                    <Field
                        label="Short description"
                        htmlFor="short_description"
                        error={errors.short_description}
                    >
                        <Input
                            id="short_description"
                            className={inputClasses}
                            value={data.short_description}
                            onChange={(e) => setData('short_description', e.target.value)}
                            placeholder="One sentence — shown on the shop listing card"
                        />
                    </Field>

                    <Field label="Description" htmlFor="description" error={errors.description}>
                        <textarea
                            id="description"
                            rows={5}
                            className={`${inputClasses} resize-none`}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                        />
                    </Field>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field label="Category (optional)" htmlFor="product_category_id">
                            <select
                                id="product_category_id"
                                className={inputClasses}
                                value={data.product_category_id}
                                onChange={(e) =>
                                    setData(
                                        'product_category_id',
                                        e.target.value ? Number(e.target.value) : '',
                                    )
                                }
                            >
                                <option value="">No category</option>
                                {categories.map((category) => (
                                    <option key={category.id} value={category.id}>
                                        {category.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Type" htmlFor="product_type" error={errors.product_type}>
                            <select
                                id="product_type"
                                className={inputClasses}
                                value={data.product_type}
                                onChange={(e) => setData('product_type', e.target.value as ProductType)}
                            >
                                {PRODUCT_TYPES.map((type) => (
                                    <option key={type.value} value={type.value}>
                                        {type.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>

                    <Field label="Linked pricing plan (optional)" htmlFor="pricing_plan_id">
                        <select
                            id="pricing_plan_id"
                            className={inputClasses}
                            value={data.pricing_plan_id}
                            onChange={(e) =>
                                setData('pricing_plan_id', e.target.value ? Number(e.target.value) : '')
                            }
                        >
                            <option value="">Not linked to a pricing plan</option>
                            {pricingPlans.map((plan) => (
                                <option key={plan.id} value={plan.id}>
                                    {plan.name}
                                </option>
                            ))}
                        </select>
                    </Field>

                    <div className="grid gap-5 sm:grid-cols-3">
                        <Field label="Price" htmlFor="price" error={errors.price}>
                            <Input
                                id="price"
                                type="number"
                                step="0.01"
                                className={inputClasses}
                                value={data.price}
                                onChange={(e) => setData('price', e.target.value)}
                            />
                        </Field>
                        <Field label="Sale price (optional)" htmlFor="sale_price" error={errors.sale_price}>
                            <Input
                                id="sale_price"
                                type="number"
                                step="0.01"
                                className={inputClasses}
                                value={data.sale_price}
                                onChange={(e) => setData('sale_price', e.target.value)}
                            />
                        </Field>
                        <Field label="Currency" htmlFor="currency" error={errors.currency}>
                            <select
                                id="currency"
                                className={inputClasses}
                                value={data.currency}
                                onChange={(e) =>
                                    setData('currency', e.target.value as (typeof CURRENCIES)[number])
                                }
                            >
                                {CURRENCIES.map((currency) => (
                                    <option key={currency} value={currency}>
                                        {currency}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>

                    <Field label="Availability note (optional)" htmlFor="availability_note">
                        <Input
                            id="availability_note"
                            className={inputClasses}
                            value={data.availability_note}
                            onChange={(e) => setData('availability_note', e.target.value)}
                            placeholder="e.g. Coming soon, Limited spots"
                        />
                    </Field>
                </div>

                <aside className="flex flex-col gap-6 lg:sticky lg:top-6">
                    <MediaPicker
                        label="Featured image"
                        value={data.featured_image}
                        onChange={(path) => setData('featured_image', path)}
                        error={errors.featured_image}
                    />

                    <div>
                        <p className="mb-2 text-sm font-medium text-ink">Gallery</p>
                        <div className="flex flex-wrap gap-3">
                            {data.gallery.map((path, i) => (
                                <div key={path + i} className="relative">
                                    <img
                                        src={path}
                                        alt=""
                                        className="h-20 w-20 rounded-[10px] border border-divider object-cover"
                                    />
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setData(
                                                'gallery',
                                                data.gallery.filter((_, idx) => idx !== i),
                                            )
                                        }
                                        className="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full border border-divider bg-surface text-dim hover:text-red-500"
                                        aria-label="Remove image"
                                    >
                                        <X size={12} />
                                    </button>
                                </div>
                            ))}
                        </div>
                        <div className="mt-3">
                            <MediaPicker
                                label=""
                                value=""
                                onChange={(path) => path && setData('gallery', [...data.gallery, path])}
                            />
                        </div>
                    </div>

                    <div className="flex flex-col gap-3">
                        <label className="flex items-center gap-2 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={data.is_active}
                                onChange={(e) => setData('is_active', e.target.checked)}
                            />
                            Active — visible on the public shop
                        </label>
                        <label className="flex items-center gap-2 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={data.purchase_enabled}
                                onChange={(e) => setData('purchase_enabled', e.target.checked)}
                            />
                            Purchase enabled — customers can check out
                        </label>
                        <label className="flex items-center gap-2 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={data.is_featured}
                                onChange={(e) => setData('is_featured', e.target.checked)}
                            />
                            Featured
                        </label>
                    </div>

                    <div className="border-t border-divider pt-6">
                        <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-dim">
                            SEO overrides (optional — falls back to name/short description)
                        </p>
                        <div className="flex flex-col gap-4">
                            <Field label="SEO title" htmlFor="seo_title">
                                <Input
                                    id="seo_title"
                                    className={inputClasses}
                                    value={data.seo.title}
                                    onChange={(e) => setData('seo', { ...data.seo, title: e.target.value })}
                                />
                            </Field>
                            <Field label="Canonical URL" htmlFor="seo_canonical">
                                <Input
                                    id="seo_canonical"
                                    className={inputClasses}
                                    value={data.seo.canonical_url}
                                    onChange={(e) =>
                                        setData('seo', { ...data.seo, canonical_url: e.target.value })
                                    }
                                />
                            </Field>
                            <Field label="SEO description" htmlFor="seo_description">
                                <textarea
                                    id="seo_description"
                                    rows={2}
                                    className={`${inputClasses} resize-none`}
                                    value={data.seo.description}
                                    onChange={(e) =>
                                        setData('seo', { ...data.seo, description: e.target.value })
                                    }
                                />
                            </Field>
                        </div>
                    </div>
                </aside>
            </form>
        </PortalLayout>
    );
}
