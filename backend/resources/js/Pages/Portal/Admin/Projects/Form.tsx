import { Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { SlugField } from '@/components/ui/slug-field';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { MediaPicker } from '@/components/media/MediaPicker';
import { type Check, PublishChecksPanel, StringList, type TitledText, TitledTextList } from '@/components/ui/list-fields';
import { MediaManager } from '@/Pages/Portal/Admin/Projects/MediaManager';
import { SectionBuilder } from '@/Pages/Portal/Admin/Projects/SectionBuilder';
import { PROJECT_STATUSES, PROJECT_STATUS_LABELS } from '@/lib/projectStatus';
import {
    type Client,
    type Project,
    type ProjectCategory,
    type Service,
    type Technology,
} from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type AdminProject = Project & {
    category_label?: string | null;
    context?: string[] | null;
    work?: TitledText[] | null;
    solution?: string[] | null;
    outcomes?: string[] | null;
    cover_alt?: string | null;
    cover_width?: number | null;
    cover_height?: number | null;
    permission_recorded_at?: string | null;
    permission_note?: string | null;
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

export default function ProjectForm({
    project,
    clients,
    categories,
    technologies,
    services,
    checks = [],
}: {
    project?: AdminProject;
    clients: Client[];
    categories: ProjectCategory[];
    technologies: Technology[];
    services: Service[];
    checks?: Check[];
}) {
    const { headless = false, frontendUrl } = usePage<{ headless?: boolean; frontendUrl: string }>().props;
    const isEdit = Boolean(project);
    const selectedTech = [...(project?.technologies ?? [])].sort(
        (a, b) => (a.pivot?.position ?? 0) - (b.pivot?.position ?? 0),
    );

    const { data, setData, post, put, processing, errors } = useForm({
        slug: project?.slug ?? '',
        name: project?.name ?? '',
        client_id: project?.client_id ?? ('' as number | ''),
        status: project?.status ?? 'planning',
        start_date: project?.start_date ?? '',
        end_date: project?.end_date ?? '',
        budget: project?.budget ?? ('' as number | ''),
        internal_notes: project?.internal_notes ?? '',

        is_public: project?.is_public ?? false,
        summary: project?.summary ?? '',
        overview: project?.overview ?? '',
        challenge: project?.challenge ?? '',
        strategy: project?.strategy ?? '',
        results: project?.results ?? '',
        featured_image: project?.featured_image ?? '',
        is_featured: project?.is_featured ?? false,
        published_at: project?.published_at?.slice(0, 10) ?? '',
        order: project?.order ?? 0,

        category_label: project?.category_label ?? '',
        context: project?.context ?? ([] as string[]),
        work: project?.work ?? ([] as TitledText[]),
        solution: project?.solution ?? ([] as string[]),
        outcomes: project?.outcomes ?? ([] as string[]),
        cover_alt: project?.cover_alt ?? '',
        cover_width: project?.cover_width ?? ('' as number | ''),
        cover_height: project?.cover_height ?? ('' as number | ''),
        permission_recorded: Boolean(project?.permission_recorded_at),
        permission_note: project?.permission_note ?? '',
        mark_content_updated: false,

        category_ids: project?.categories?.map((c) => c.id) ?? ([] as number[]),
        technology_ids: selectedTech.map((t) => t.id),
        technology_labels: Object.fromEntries(selectedTech.map((t) => [t.id, t.pivot?.label ?? ''])) as Record<number, string>,
        service_ids: project?.services?.map((s) => s.id) ?? ([] as number[]),

        seo: {
            title: project?.seo?.title ?? '',
            description: project?.seo?.description ?? '',
            canonical_url: project?.seo?.canonical_url ?? '',
            og_image: project?.seo?.og_image ?? '',
            robots: project?.seo?.robots ?? '',
            og_title: project?.seo?.og_title ?? '',
            og_description: project?.seo?.og_description ?? '',
            og_image_alt: project?.seo?.og_image_alt ?? '',
            og_image_width: project?.seo?.og_image_width ?? ('' as number | ''),
            og_image_height: project?.seo?.og_image_height ?? ('' as number | ''),
        },
    });

    const firstError = (prefix: string) =>
        Object.entries(errors).find(([key]) => key === prefix || key.startsWith(prefix + '.'))?.[1];
    const seo = data.seo;
    const setSeo = (patch: Partial<typeof seo>) => setData('seo', { ...seo, ...patch });
    const descriptionLength = (seo.description || data.summary).length;

    function submit(e: FormEvent) {
        e.preventDefault();
        if (isEdit && project) {
            put(`/portal/admin/website/projects/${project.slug}`);
        } else {
            post('/portal/admin/website/projects');
        }
    }

    function toggleId(field: 'category_ids' | 'technology_ids' | 'service_ids', id: number) {
        setData(
            field,
            data[field].includes(id)
                ? data[field].filter((existing) => existing !== id)
                : [...data[field], id],
        );
    }

    const [sidebarTab, setSidebarTab] = useState<'details' | 'media' | 'sections' | 'testimonials' | 'seo'>(
        'details',
    );

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/website/projects"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Portfolio
            </Link>
            <div className="mt-3 flex flex-wrap items-center justify-between gap-4">
                <h1 className="font-display text-2xl font-semibold tracking-tight">
                    {isEdit ? `Edit ${project?.name}` : 'New project'}
                </h1>
                <div className="flex items-center gap-4">
                    {isEdit && project && !headless && (
                        <Link
                            href={`/portal/admin/projects/${project.slug}`}
                            className="text-sm text-muted hover:text-ink"
                        >
                            Open workspace →
                        </Link>
                    )}
                    {isEdit && project?.is_public && project.published_at && (
                        <a
                            href={`${frontendUrl}/work/${project.slug}`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-sm text-muted hover:text-ink"
                        >
                            View live →
                        </a>
                    )}
                    <Button type="submit" form="project-form" disabled={processing}>
                        {isEdit ? 'Save changes' : 'Create project'}
                    </Button>
                </div>
            </div>

            <form
                id="project-form"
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

                    <Field label="Summary" htmlFor="summary" error={errors.summary}>
                        <Input
                            id="summary"
                            className={inputClasses}
                            value={data.summary}
                            onChange={(e) => setData('summary', e.target.value)}
                            placeholder="One sentence — shown on /work cards"
                        />
                    </Field>

                    <Field label="Category label" htmlFor="category_label" error={errors.category_label}>
                        <Input
                            id="category_label"
                            className={inputClasses}
                            value={data.category_label}
                            onChange={(e) => setData('category_label', e.target.value)}
                            placeholder="Short label shown on the card, e.g. Website, CMS, quote engine"
                        />
                    </Field>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field label="Client (optional)" htmlFor="client_id">
                            <select
                                id="client_id"
                                className={inputClasses}
                                value={data.client_id}
                                onChange={(e) =>
                                    setData('client_id', e.target.value ? Number(e.target.value) : '')
                                }
                            >
                                <option value="">No client — internal / own product</option>
                                {clients.map((client) => (
                                    <option key={client.id} value={client.id}>
                                        {client.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Status" htmlFor="status" error={errors.status}>
                            <select
                                id="status"
                                className={inputClasses}
                                value={data.status}
                                onChange={(e) => setData('status', e.target.value as typeof data.status)}
                            >
                                {PROJECT_STATUSES.map((status) => (
                                    <option key={status} value={status}>
                                        {PROJECT_STATUS_LABELS[status]}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field label="Start date" htmlFor="start_date">
                            <Input
                                id="start_date"
                                type="date"
                                className={inputClasses}
                                value={data.start_date}
                                onChange={(e) => setData('start_date', e.target.value)}
                            />
                        </Field>
                        <Field label="End date" htmlFor="end_date" error={errors.end_date}>
                            <Input
                                id="end_date"
                                type="date"
                                className={inputClasses}
                                value={data.end_date}
                                onChange={(e) => setData('end_date', e.target.value)}
                            />
                        </Field>
                    </div>

                    <Field label="Internal notes (never public)" htmlFor="internal_notes">
                        <textarea
                            id="internal_notes"
                            rows={3}
                            className={`${inputClasses} resize-none`}
                            value={data.internal_notes}
                            onChange={(e) => setData('internal_notes', e.target.value)}
                        />
                    </Field>

                    <div className="flex flex-col gap-6 border-t border-divider pt-6">
                        <div>
                            <p className="mb-1 text-xs font-semibold uppercase tracking-wider text-dim">
                                Page content on the website
                            </p>
                            <p className="text-sm text-muted">
                                Only facts the owner has verified. Leave a list empty rather than padding it: an
                                empty list simply hides that section.
                            </p>
                        </div>
                        <StringList
                            label="What the product is"
                            items={data.context}
                            onChange={(items) => setData('context', items)}
                            addLabel="Add paragraph"
                            multiline
                            error={firstError('context')}
                        />
                        <TitledTextList
                            label="What was built"
                            items={data.work}
                            onChange={(items) => setData('work', items)}
                            addLabel="Add part"
                            titlePlaceholder="Part of the product"
                            descriptionPlaceholder="What it does"
                            error={firstError('work')}
                        />
                        <StringList
                            label="How it works"
                            items={data.solution}
                            onChange={(items) => setData('solution', items)}
                            addLabel="Add paragraph"
                            multiline
                            error={firstError('solution')}
                        />
                        <StringList
                            label="Verified results"
                            hint="Only a measured result with a source and recorded permission. Never estimates."
                            items={data.outcomes}
                            onChange={(items) => setData('outcomes', items)}
                            addLabel="Add result"
                            error={firstError('outcomes')}
                        />
                    </div>

                    <div className="border-t border-divider pt-6">
                        <p className="mb-1 text-xs font-semibold uppercase tracking-wider text-dim">
                            Case study story
                        </p>
                        <p className="mb-4 text-sm text-muted">
                            The fixed narrative spine of the case study — omit any field a project
                            doesn&apos;t have a real answer for rather than padding it out.
                        </p>
                        <div className="flex flex-col gap-5">
                            <Field label="Overview" htmlFor="overview" error={errors.overview}>
                                <textarea
                                    id="overview"
                                    rows={3}
                                    className={`${inputClasses} resize-none`}
                                    value={data.overview}
                                    onChange={(e) => setData('overview', e.target.value)}
                                />
                            </Field>
                            <Field label="The challenge" htmlFor="challenge" error={errors.challenge}>
                                <textarea
                                    id="challenge"
                                    rows={3}
                                    className={`${inputClasses} resize-none`}
                                    value={data.challenge}
                                    onChange={(e) => setData('challenge', e.target.value)}
                                />
                            </Field>
                            <Field label="Approach / strategy" htmlFor="strategy" error={errors.strategy}>
                                <textarea
                                    id="strategy"
                                    rows={3}
                                    className={`${inputClasses} resize-none`}
                                    value={data.strategy}
                                    onChange={(e) => setData('strategy', e.target.value)}
                                />
                            </Field>
                            <Field label="Results" htmlFor="results" error={errors.results}>
                                <textarea
                                    id="results"
                                    rows={3}
                                    className={`${inputClasses} resize-none`}
                                    value={data.results}
                                    onChange={(e) => setData('results', e.target.value)}
                                    placeholder="Qualitative outcomes — never invented metrics"
                                />
                            </Field>
                        </div>
                    </div>
                </div>

                <aside className="lg:sticky lg:top-6">
                    <Tabs value={sidebarTab} onValueChange={(v) => setSidebarTab(v as typeof sidebarTab)}>
                        <TabsList>
                            <TabsTrigger value="details">Details</TabsTrigger>
                            <TabsTrigger value="media" disabled={!isEdit}>
                                Media
                            </TabsTrigger>
                            <TabsTrigger value="sections" disabled={!isEdit}>
                                Sections
                            </TabsTrigger>
                            <TabsTrigger value="testimonials" disabled={!isEdit}>
                                Testimonials
                            </TabsTrigger>
                            <TabsTrigger value="seo">SEO</TabsTrigger>
                        </TabsList>

                        <TabsContent value="details" className="mt-6 flex flex-col gap-6">
                            <PublishChecksPanel checks={checks} />

                            <fieldset className="rounded-[14px] border border-divider p-4">
                                <legend className="px-1 text-sm font-medium text-ink">Publication permission</legend>
                                <p className="mb-3 text-xs text-dim">
                                    A project is shown on the website only when someone has approved showing it, its
                                    screenshots and any credit. Record who approved it and where.
                                </p>
                                <label className="flex items-center gap-2 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        checked={data.permission_recorded}
                                        onChange={(e) => setData('permission_recorded', e.target.checked)}
                                    />
                                    Permission recorded
                                </label>
                                <div className="mt-3">
                                    <Field
                                        label="Who approved it, and where it is recorded"
                                        htmlFor="permission_note"
                                        error={errors.permission_note ?? errors.permission_recorded}
                                    >
                                        <textarea
                                            id="permission_note"
                                            rows={2}
                                            className={inputClasses + ' resize-y'}
                                            value={data.permission_note}
                                            onChange={(e) => setData('permission_note', e.target.value)}
                                        />
                                    </Field>
                                </div>
                            </fieldset>

                            <MediaPicker
                                label="Featured image"
                                value={data.featured_image}
                                onChange={(path) => setData('featured_image', path)}
                            />
                            <Field label="Cover: what the picture shows (alt text)" htmlFor="cover_alt" error={errors.cover_alt}>
                                <Input
                                    id="cover_alt"
                                    className={inputClasses}
                                    value={data.cover_alt}
                                    onChange={(e) => setData('cover_alt', e.target.value)}
                                    placeholder="Filled from the media library when it has alt text"
                                />
                            </Field>
                            <div className="grid grid-cols-2 gap-3">
                                <Field label="Width (px)" htmlFor="cover_width" error={errors.cover_width}>
                                    <Input
                                        id="cover_width"
                                        type="number"
                                        className={inputClasses}
                                        value={data.cover_width}
                                        onChange={(e) => setData('cover_width', e.target.value === '' ? '' : Number(e.target.value))}
                                    />
                                </Field>
                                <Field label="Height (px)" htmlFor="cover_height" error={errors.cover_height}>
                                    <Input
                                        id="cover_height"
                                        type="number"
                                        className={inputClasses}
                                        value={data.cover_height}
                                        onChange={(e) => setData('cover_height', e.target.value === '' ? '' : Number(e.target.value))}
                                    />
                                </Field>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                                <Field label="Published date" htmlFor="published_at">
                                    <Input
                                        id="published_at"
                                        type="date"
                                        className={inputClasses}
                                        value={data.published_at}
                                        onChange={(e) => setData('published_at', e.target.value)}
                                    />
                                </Field>
                                <Field label="Order" htmlFor="order">
                                    <Input
                                        id="order"
                                        type="number"
                                        className={inputClasses}
                                        value={data.order}
                                        onChange={(e) => setData('order', Number(e.target.value))}
                                    />
                                </Field>
                            </div>

                            <div className="flex flex-col gap-3">
                                <label className="flex items-center gap-2 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        checked={data.is_public}
                                        onChange={(e) => setData('is_public', e.target.checked)}
                                    />
                                    Public — appears on /work once a published date is also set
                                </label>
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
                                            Sets the date search engines see in the sitemap. For real content changes only.
                                        </span>
                                    </span>
                                </label>
                            </div>

                            <div className="border-t border-divider pt-6">
                                <p className="mb-3 text-sm font-medium text-ink">Categories</p>
                                <div className="flex flex-wrap gap-2">
                                    {categories.map((category) => {
                                        const active = data.category_ids.includes(category.id);
                                        return (
                                            <button
                                                key={category.id}
                                                type="button"
                                                onClick={() => toggleId('category_ids', category.id)}
                                                className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                                                    active
                                                        ? 'border-accent bg-accent/10 text-accent'
                                                        : 'border-divider text-dim hover:text-ink'
                                                }`}
                                            >
                                                {category.name}
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>

                            <div>
                                <p className="mb-3 text-sm font-medium text-ink">Technologies</p>
                                <div className="flex flex-wrap gap-2">
                                    {technologies.map((technology) => {
                                        const active = data.technology_ids.includes(technology.id);
                                        return (
                                            <button
                                                key={technology.id}
                                                type="button"
                                                onClick={() => toggleId('technology_ids', technology.id)}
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
                                    <div className="mt-3 grid gap-2">
                                        {data.technology_ids.map((id) => {
                                            const tech = technologies.find((t) => t.id === id);
                                            return (
                                                <Input
                                                    key={id}
                                                    className={inputClasses}
                                                    aria-label={'Version or note for ' + tech?.name}
                                                    placeholder={tech?.name + ': version (optional), e.g. 13'}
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
                                <p className="mb-3 text-sm font-medium text-ink">Related services</p>
                                <div className="flex flex-wrap gap-2">
                                    {services.map((service) => {
                                        const active = data.service_ids.includes(service.id);
                                        return (
                                            <button
                                                key={service.id}
                                                type="button"
                                                onClick={() => toggleId('service_ids', service.id)}
                                                className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                                                    active
                                                        ? 'border-accent bg-accent/10 text-accent'
                                                        : 'border-divider text-dim hover:text-ink'
                                                }`}
                                            >
                                                {service.name}
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        </TabsContent>

                        <TabsContent value="media" className="mt-6">
                            {isEdit && project ? (
                                <MediaManager projectSlug={project.slug} media={project.media ?? []} />
                            ) : (
                                <p className="text-sm text-muted">Save the project first to add media.</p>
                            )}
                        </TabsContent>

                        <TabsContent value="sections" className="mt-6">
                            {isEdit && project ? (
                                <SectionBuilder
                                    projectSlug={project.slug}
                                    sections={project.sections ?? []}
                                />
                            ) : (
                                <p className="text-sm text-muted">
                                    Save the project first to build sections.
                                </p>
                            )}
                        </TabsContent>

                        <TabsContent value="testimonials" className="mt-6">
                            {isEdit && project ? (
                                <div className="flex flex-col gap-3">
                                    {(project.testimonials ?? []).length === 0 && (
                                        <p className="text-sm text-muted">
                                            No testimonials for this project yet.
                                        </p>
                                    )}
                                    {(project.testimonials ?? []).map((testimonial) => (
                                        <div key={testimonial.id} className="neu-subtle rounded-[14px] p-4">
                                            <p className="text-sm text-ink">
                                                &ldquo;{testimonial.quote}&rdquo;
                                            </p>
                                            <p className="mt-2 text-xs text-dim">{testimonial.author}</p>
                                        </div>
                                    ))}
                                    <Link
                                        href="/portal/admin/website/testimonials"
                                        className="text-sm text-accent hover:underline"
                                    >
                                        Manage testimonials →
                                    </Link>
                                </div>
                            ) : (
                                <p className="text-sm text-muted">
                                    Save the project first to attach testimonials.
                                </p>
                            )}
                        </TabsContent>

                        <TabsContent value="seo" className="mt-6 flex flex-col gap-4">
                            <p className="text-xs text-dim">Search and sharing. Empty boxes use the name and summary.</p>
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
                                    className={inputClasses + ' resize-y'}
                                    value={seo.description}
                                    onChange={(e) => setSeo({ description: e.target.value })}
                                    placeholder={data.summary}
                                />
                                <span
                                    className={
                                        'mt-1 block text-xs ' +
                                        (descriptionLength >= 50 && descriptionLength <= 170 ? 'text-dim' : 'text-red-500')
                                    }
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
                                    className={inputClasses + ' resize-y'}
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
                        </TabsContent>
                    </Tabs>
                </aside>
            </form>
        </PortalLayout>
    );
}
