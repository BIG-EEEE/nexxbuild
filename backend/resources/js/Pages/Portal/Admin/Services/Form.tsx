import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { SlugField } from '@/components/ui/slug-field';
import { Input } from '@/components/ui/input';
import { MediaPicker } from '@/components/media/MediaPicker';
import { type Check, PublishChecksPanel, StringList, type TitledText, TitledTextList } from '@/components/ui/list-fields';
import { type Service, type Technology } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type AdminService = Service & {
    tier?: 'primary' | 'supporting';
    hero_heading?: string | null;
    hero_intro?: string[] | null;
    problems?: string[] | null;
    deliverables?: TitledText[] | null;
    process_steps?: TitledText[] | null;
    related_services?: string[] | null;
    cta_label?: string | null;
    cta_href?: string | null;
    technologies?: (Technology & { pivot?: { label: string | null; position: number } })[];
    seo?: {
        title: string | null;
        description: string | null;
        canonical_url: string | null;
        og_image: string | null;
        robots: string | null;
        og_title: string | null;
        og_description: string | null;
        og_image_alt: string | null;
        og_image_width: number | null;
        og_image_height: number | null;
    } | null;
};

type Status = 'draft' | 'published' | 'archived';

export default function ServiceForm({
    service,
    technologies,
    otherServices = [],
    checks = [],
}: {
    service?: AdminService;
    technologies: Technology[];
    otherServices?: { slug: string; name: string }[];
    checks?: Check[];
}) {
    const isEdit = Boolean(service);

    // Selected technologies keep the order they were chosen in (`position` on the link).
    const selected = [...(service?.technologies ?? [])].sort(
        (a, b) => (a.pivot?.position ?? 0) - (b.pivot?.position ?? 0),
    );

    const { data, setData, post, put, processing, errors } = useForm({
        slug: service?.slug ?? '',
        name: service?.name ?? '',
        tier: service?.tier ?? 'primary',
        tagline: service?.tagline ?? '',
        short_description: service?.short_description ?? '',
        description: service?.description ?? '',
        hero_heading: service?.hero_heading ?? '',
        hero_intro: service?.hero_intro ?? ([] as string[]),
        problems: service?.problems ?? ([] as string[]),
        deliverables: service?.deliverables ?? ([] as TitledText[]),
        process_steps: service?.process_steps ?? ([] as TitledText[]),
        related_services: service?.related_services ?? ([] as string[]),
        cta_label: service?.cta_label ?? '',
        cta_href: service?.cta_href ?? '',
        icon: service?.icon ?? '',
        featured_image: service?.featured_image ?? '',
        status: (service?.status ?? 'draft') as Status,
        is_featured: service?.is_featured ?? false,
        order: service?.order ?? 0,
        mark_content_updated: false,
        technology_ids: selected.map((t) => t.id),
        technology_labels: Object.fromEntries(selected.map((t) => [t.id, t.pivot?.label ?? ''])) as Record<number, string>,
        seo: {
            title: service?.seo?.title ?? '',
            description: service?.seo?.description ?? '',
            canonical_url: service?.seo?.canonical_url ?? '',
            og_image: service?.seo?.og_image ?? '',
            robots: service?.seo?.robots ?? '',
            og_title: service?.seo?.og_title ?? '',
            og_description: service?.seo?.og_description ?? '',
            og_image_alt: service?.seo?.og_image_alt ?? '',
            og_image_width: service?.seo?.og_image_width ?? ('' as number | ''),
            og_image_height: service?.seo?.og_image_height ?? ('' as number | ''),
        },
    });

    // Laravel reports nested errors as "deliverables.0.title"; show the first one for a list.
    const firstError = (prefix: string) =>
        Object.entries(errors).find(([key]) => key === prefix || key.startsWith(`${prefix}.`))?.[1];

    function submit(e: FormEvent) {
        e.preventDefault();
        if (isEdit && service) {
            put(`/portal/admin/website/services/${service.slug}`);
        } else {
            post('/portal/admin/website/services');
        }
    }

    function toggleTechnology(id: number) {
        setData(
            'technology_ids',
            data.technology_ids.includes(id)
                ? data.technology_ids.filter((t) => t !== id)
                : [...data.technology_ids, id],
        );
    }

    function toggleRelated(slug: string) {
        setData(
            'related_services',
            data.related_services.includes(slug)
                ? data.related_services.filter((s) => s !== slug)
                : [...data.related_services, slug],
        );
    }

    const seo = data.seo;
    const setSeo = (patch: Partial<typeof seo>) => setData('seo', { ...seo, ...patch });
    const descriptionLength = (seo.description || data.short_description).length;

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/website/services"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Services
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">
                    {isEdit ? `Edit ${service?.name}` : 'New service'}
                </h1>
                <Button type="submit" form="service-form" disabled={processing}>
                    {isEdit ? 'Save changes' : 'Create service'}
                </Button>
            </div>

            <form
                id="service-form"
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
                    {isEdit && (
                        <p className="-mt-3 text-xs text-dim">
                            Changing the address of a published service adds a permanent redirect from the old one.
                        </p>
                    )}

                    <Field label="Page headline" htmlFor="hero_heading" error={errors.hero_heading}>
                        <Input
                            id="hero_heading"
                            className={inputClasses}
                            value={data.hero_heading}
                            onChange={(e) => setData('hero_heading', e.target.value)}
                            placeholder="The large line at the top of the service page"
                        />
                    </Field>

                    <Field
                        label="Summary (shown on cards)"
                        htmlFor="short_description"
                        error={errors.short_description}
                    >
                        <Input
                            id="short_description"
                            className={inputClasses}
                            value={data.short_description}
                            onChange={(e) => setData('short_description', e.target.value)}
                        />
                    </Field>

                    <Field label="Tagline" htmlFor="tagline" error={errors.tagline}>
                        <Input
                            id="tagline"
                            className={inputClasses}
                            value={data.tagline}
                            onChange={(e) => setData('tagline', e.target.value)}
                        />
                    </Field>

                    <Field label="Description (used when no introduction is written)" htmlFor="description" error={errors.description}>
                        <textarea
                            id="description"
                            rows={3}
                            className={`${inputClasses} resize-y`}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                        />
                    </Field>

                    <StringList
                        label="Introduction paragraphs"
                        hint="Shown under the headline, one paragraph per box."
                        items={data.hero_intro}
                        onChange={(items) => setData('hero_intro', items)}
                        addLabel="Add paragraph"
                        multiline
                        error={firstError('hero_intro')}
                    />

                    <StringList
                        label="Problems this solves"
                        hint="In the visitor's own words."
                        items={data.problems}
                        onChange={(items) => setData('problems', items)}
                        addLabel="Add problem"
                        error={firstError('problems')}
                    />

                    <TitledTextList
                        label="What is included (deliverables)"
                        hint="At least one is needed to publish."
                        items={data.deliverables}
                        onChange={(items) => setData('deliverables', items)}
                        addLabel="Add deliverable"
                        titlePlaceholder="A deliverable the client actually gets"
                        descriptionPlaceholder="What it is, in one or two sentences"
                        error={errors.deliverables ?? firstError('deliverables')}
                    />

                    <TitledTextList
                        label="Process steps (optional)"
                        hint="Leave empty to use the standard engagement steps."
                        items={data.process_steps}
                        onChange={(items) => setData('process_steps', items)}
                        addLabel="Add step"
                        titlePlaceholder="Step name"
                        error={firstError('process_steps')}
                    />

                    <div>
                        <p className="mb-2 text-sm font-medium text-ink">Technologies</p>
                        <div className="flex flex-wrap gap-2">
                            {technologies.map((technology) => {
                                const active = data.technology_ids.includes(technology.id);
                                return (
                                    <button
                                        key={technology.id}
                                        type="button"
                                        aria-pressed={active}
                                        onClick={() => toggleTechnology(technology.id)}
                                        className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                                            active
                                                ? 'border-accent bg-accent/10 text-accent'
                                                : 'border-divider text-dim hover:text-ink'
                                        }`}
                                    >
                                        {technology.name}
                                    </button>
                                );
                            })}
                        </div>
                        {data.technology_ids.length > 0 && (
                            <div className="mt-3 grid gap-2 sm:grid-cols-2">
                                {data.technology_ids.map((id) => {
                                    const tech = technologies.find((t) => t.id === id);
                                    return (
                                        <Input
                                            key={id}
                                            className={inputClasses}
                                            aria-label={`Version or note for ${tech?.name}`}
                                            placeholder={`${tech?.name}: version (optional), e.g. 13`}
                                            value={data.technology_labels[id] ?? ''}
                                            onChange={(e) =>
                                                setData('technology_labels', {
                                                    ...data.technology_labels,
                                                    [id]: e.target.value,
                                                })
                                            }
                                        />
                                    );
                                })}
                            </div>
                        )}
                    </div>

                    <div>
                        <p className="mb-2 text-sm font-medium text-ink">Related services</p>
                        <div className="flex flex-wrap gap-2">
                            {otherServices.map((other) => {
                                const active = data.related_services.includes(other.slug);
                                return (
                                    <button
                                        key={other.slug}
                                        type="button"
                                        aria-pressed={active}
                                        onClick={() => toggleRelated(other.slug)}
                                        className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                                            active
                                                ? 'border-accent bg-accent/10 text-accent'
                                                : 'border-divider text-dim hover:text-ink'
                                        }`}
                                    >
                                        {other.name}
                                    </button>
                                );
                            })}
                        </div>
                        {firstError('related_services') && (
                            <p role="alert" className="mt-1.5 text-xs text-red-500">
                                {firstError('related_services')}
                            </p>
                        )}
                    </div>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field label="Call-to-action label" htmlFor="cta_label" error={errors.cta_label}>
                            <Input
                                id="cta_label"
                                className={inputClasses}
                                value={data.cta_label}
                                onChange={(e) => setData('cta_label', e.target.value)}
                                placeholder="Start a project"
                            />
                        </Field>
                        <Field label="Call-to-action link" htmlFor="cta_href" error={errors.cta_href}>
                            <Input
                                id="cta_href"
                                className={inputClasses}
                                value={data.cta_href}
                                onChange={(e) => setData('cta_href', e.target.value)}
                                placeholder="/contact"
                            />
                        </Field>
                    </div>
                </div>

                <aside className="flex flex-col gap-6 lg:sticky lg:top-6">
                    <PublishChecksPanel checks={checks} />

                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                        <Field label="Status" htmlFor="status" error={errors.status}>
                            <select
                                id="status"
                                className={inputClasses}
                                value={data.status}
                                onChange={(e) => setData('status', e.target.value as Status)}
                            >
                                <option value="draft">Draft (not on the website)</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived (not on the website)</option>
                            </select>
                        </Field>
                        <Field label="Group" htmlFor="tier" error={errors.tier}>
                            <select
                                id="tier"
                                className={inputClasses}
                                value={data.tier}
                                onChange={(e) => setData('tier', e.target.value as 'primary' | 'supporting')}
                            >
                                <option value="primary">Primary: a product we build</option>
                                <option value="supporting">Supporting: usually alongside another</option>
                            </select>
                        </Field>
                        <Field label="Order" htmlFor="order" error={errors.order}>
                            <Input
                                id="order"
                                type="number"
                                className={inputClasses}
                                value={data.order}
                                onChange={(e) => setData('order', Number(e.target.value))}
                            />
                        </Field>
                    </div>

                    <label className="flex items-center gap-2 text-sm text-ink">
                        <input
                            type="checkbox"
                            checked={data.is_featured}
                            onChange={(e) => setData('is_featured', e.target.checked)}
                        />
                        Featured
                    </label>
                    <label className="flex items-start gap-2 text-sm text-ink">
                        <input
                            type="checkbox"
                            className="mt-1"
                            checked={data.mark_content_updated}
                            onChange={(e) => setData('mark_content_updated', e.target.checked)}
                        />
                        <span>
                            Mark the content as updated now
                            <span className="block text-xs text-dim">
                                Sets the date search engines see in the sitemap. Tick it for real content changes, not
                                small fixes.
                            </span>
                        </span>
                    </label>

                    <Field label="Icon (image path on the website)" htmlFor="icon" error={errors.icon}>
                        <Input
                            id="icon"
                            className={inputClasses}
                            value={data.icon}
                            onChange={(e) => setData('icon', e.target.value)}
                            placeholder="/3d/icons/computer.webp"
                        />
                    </Field>
                    <MediaPicker
                        label="Featured image"
                        value={data.featured_image}
                        onChange={(path) => setData('featured_image', path)}
                        error={errors.featured_image}
                    />

                    <div className="border-t border-divider pt-6">
                        <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-dim">Search and sharing</p>
                        <div className="flex flex-col gap-4">
                            <Field label="Search title" htmlFor="seo_title" error={errors['seo.title']}>
                                <Input
                                    id="seo_title"
                                    className={inputClasses}
                                    value={seo.title}
                                    onChange={(e) => setSeo({ title: e.target.value })}
                                    placeholder={data.name}
                                />
                                <span className="mt-1 block text-xs text-dim">{(seo.title || data.name).length} / 70</span>
                            </Field>
                            <Field label="Search description" htmlFor="seo_description" error={errors['seo.description']}>
                                <textarea
                                    id="seo_description"
                                    rows={3}
                                    className={`${inputClasses} resize-y`}
                                    value={seo.description}
                                    onChange={(e) => setSeo({ description: e.target.value })}
                                    placeholder={data.short_description}
                                />
                                <span
                                    className={`mt-1 block text-xs ${
                                        descriptionLength >= 50 && descriptionLength <= 170 ? 'text-dim' : 'text-red-500'
                                    }`}
                                >
                                    {descriptionLength} characters (50 to 170 needed)
                                </span>
                            </Field>
                            <Field label="Canonical URL" htmlFor="seo_canonical" error={errors['seo.canonical_url']}>
                                <Input
                                    id="seo_canonical"
                                    className={inputClasses}
                                    value={seo.canonical_url}
                                    onChange={(e) => setSeo({ canonical_url: e.target.value })}
                                />
                            </Field>
                            <Field label="Search engines" htmlFor="seo_robots" error={errors['seo.robots']}>
                                <select
                                    id="seo_robots"
                                    className={inputClasses}
                                    value={seo.robots || 'index,follow'}
                                    onChange={(e) => setSeo({ robots: e.target.value })}
                                >
                                    <option value="index,follow">Show in search results</option>
                                    <option value="noindex,follow">Hide from search results (noindex)</option>
                                </select>
                            </Field>
                            <Field label="Social title" htmlFor="seo_og_title" error={errors['seo.og_title']}>
                                <Input
                                    id="seo_og_title"
                                    className={inputClasses}
                                    value={seo.og_title}
                                    onChange={(e) => setSeo({ og_title: e.target.value })}
                                />
                            </Field>
                            <Field label="Social description" htmlFor="seo_og_description" error={errors['seo.og_description']}>
                                <textarea
                                    id="seo_og_description"
                                    rows={2}
                                    className={`${inputClasses} resize-y`}
                                    value={seo.og_description}
                                    onChange={(e) => setSeo({ og_description: e.target.value })}
                                />
                            </Field>
                            <MediaPicker
                                label="Social image"
                                value={seo.og_image}
                                onChange={(path) => setSeo({ og_image: path })}
                                error={errors['seo.og_image']}
                            />
                            <Field label="Social image: what it shows (alt text)" htmlFor="seo_og_alt" error={errors['seo.og_image_alt']}>
                                <Input
                                    id="seo_og_alt"
                                    className={inputClasses}
                                    value={seo.og_image_alt}
                                    onChange={(e) => setSeo({ og_image_alt: e.target.value })}
                                />
                            </Field>
                            <div className="grid grid-cols-2 gap-3">
                                <Field label="Image width (px)" htmlFor="seo_og_w" error={errors['seo.og_image_width']}>
                                    <Input
                                        id="seo_og_w"
                                        type="number"
                                        className={inputClasses}
                                        value={seo.og_image_width}
                                        onChange={(e) => setSeo({ og_image_width: e.target.value === '' ? '' : Number(e.target.value) })}
                                    />
                                </Field>
                                <Field label="Image height (px)" htmlFor="seo_og_h" error={errors['seo.og_image_height']}>
                                    <Input
                                        id="seo_og_h"
                                        type="number"
                                        className={inputClasses}
                                        value={seo.og_image_height}
                                        onChange={(e) => setSeo({ og_image_height: e.target.value === '' ? '' : Number(e.target.value) })}
                                    />
                                </Field>
                            </div>
                        </div>
                    </div>
                </aside>
            </form>
        </PortalLayout>
    );
}
