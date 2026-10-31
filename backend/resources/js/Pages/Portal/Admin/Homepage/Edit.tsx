import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { MediaPicker } from '@/components/media/MediaPicker';
import { type Faq, type HomepageSetting, type Testimonial } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type MinimalProject = { id: number; name: string; slug: string };
type MinimalTestimonial = Pick<Testimonial, 'id' | 'author'> & { company?: string | null };
type MinimalFaq = Pick<Faq, 'id' | 'question'>;

function VisibilityToggle({
    label,
    checked,
    onChange,
}: {
    label: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
}) {
    return (
        <label className="flex items-center gap-2.5 text-sm text-ink">
            <input
                type="checkbox"
                checked={checked}
                onChange={(e) => onChange(e.target.checked)}
                className="h-4 w-4 rounded border-divider accent-accent"
            />
            {label}
        </label>
    );
}

export default function HomepageEdit({
    settings,
    projects,
    testimonials,
    faqs,
}: {
    settings: HomepageSetting;
    projects: MinimalProject[];
    testimonials: MinimalTestimonial[];
    faqs: MinimalFaq[];
}) {
    const { data, setData, put, processing, errors } = useForm({
        hero_visible: settings.hero_visible,
        hero_eyebrow: settings.hero_eyebrow ?? '',
        hero_headline_line_1: settings.hero_headline_line_1 ?? '',
        hero_headline_line_2: settings.hero_headline_line_2 ?? '',
        hero_supporting_copy: settings.hero_supporting_copy ?? '',
        hero_image_path: settings.hero_image_path ?? '',
        hero_image_alt: settings.hero_image_alt ?? '',
        hero_primary_cta_label: settings.hero_primary_cta_label ?? '',
        hero_primary_cta_href: settings.hero_primary_cta_href ?? '',
        hero_secondary_cta_label: settings.hero_secondary_cta_label ?? '',
        hero_secondary_cta_href: settings.hero_secondary_cta_href ?? '',
        hero_recent_work_note: settings.hero_recent_work_note ?? '',

        work_visible: settings.work_visible,
        work_heading: settings.work_heading ?? '',
        work_description: settings.work_description ?? '',
        work_count: settings.work_count,
        work_project_ids: settings.work_project_ids ?? ([] as number[]),

        trust_visible: settings.trust_visible,
        trust_heading: settings.trust_heading ?? '',
        trust_description: settings.trust_description ?? '',

        capabilities_visible: settings.capabilities_visible,
        process_visible: settings.process_visible,
        whykmd_visible: settings.whykmd_visible,
        techwall_visible: settings.techwall_visible,
        products_visible: settings.products_visible,

        testimonials_visible: settings.testimonials_visible,
        testimonials_heading: settings.testimonials_heading ?? '',
        testimonial_ids: settings.testimonial_ids ?? ([] as number[]),

        faq_visible: settings.faq_visible,
        faq_heading: settings.faq_heading ?? '',
        faq_ids: settings.faq_ids ?? ([] as number[]),

        cta_visible: settings.cta_visible,
        cta_heading: settings.cta_heading ?? '',
        cta_copy: settings.cta_copy ?? '',
        cta_button_label: settings.cta_button_label ?? '',
        cta_button_href: settings.cta_button_href ?? '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/homepage');
    }

    function toggleId(field: 'work_project_ids' | 'testimonial_ids' | 'faq_ids', id: number) {
        setData(
            field,
            data[field].includes(id)
                ? data[field].filter((existing) => existing !== id)
                : [...data[field], id],
        );
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/website-manager"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Website Manager
            </Link>
            <div className="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Homepage</h1>
                    <p className="mt-1 text-sm text-muted">
                        Control what the homepage says and shows — the layout and design stay fixed, the
                        content is yours to edit.
                    </p>
                </div>
                <div className="flex items-center gap-4">
                    <Link
                        href="/portal/admin/website/marquee-images"
                        className="shrink-0 text-sm text-muted hover:text-ink"
                    >
                        Manage scroller images →
                    </Link>
                    <Button type="submit" form="homepage-form" disabled={processing}>
                        Save homepage settings
                    </Button>
                </div>
            </div>

            <form id="homepage-form" onSubmit={submit} className="mt-8">
                <Tabs defaultValue="hero">
                    <TabsList>
                        <TabsTrigger value="hero">Hero</TabsTrigger>
                        <TabsTrigger value="sections">Sections</TabsTrigger>
                        <TabsTrigger value="work">Work</TabsTrigger>
                        <TabsTrigger value="trust">Trust</TabsTrigger>
                        <TabsTrigger value="testimonials">Testimonials</TabsTrigger>
                        <TabsTrigger value="faq">FAQ</TabsTrigger>
                        <TabsTrigger value="cta">CTA</TabsTrigger>
                    </TabsList>

                    <TabsContent value="hero">
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
                            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                                <Field label="Eyebrow" htmlFor="hero_eyebrow" error={errors.hero_eyebrow}>
                                    <Input
                                        id="hero_eyebrow"
                                        className={inputClasses}
                                        value={data.hero_eyebrow}
                                        onChange={(e) => setData('hero_eyebrow', e.target.value)}
                                    />
                                </Field>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        label="Headline — line 1"
                                        htmlFor="hero_headline_line_1"
                                        error={errors.hero_headline_line_1}
                                    >
                                        <Input
                                            id="hero_headline_line_1"
                                            className={inputClasses}
                                            value={data.hero_headline_line_1}
                                            onChange={(e) => setData('hero_headline_line_1', e.target.value)}
                                        />
                                    </Field>
                                    <Field
                                        label="Headline — line 2"
                                        htmlFor="hero_headline_line_2"
                                        error={errors.hero_headline_line_2}
                                    >
                                        <Input
                                            id="hero_headline_line_2"
                                            className={inputClasses}
                                            value={data.hero_headline_line_2}
                                            onChange={(e) => setData('hero_headline_line_2', e.target.value)}
                                        />
                                    </Field>
                                </div>
                                <Field
                                    label="Supporting copy (optional)"
                                    htmlFor="hero_supporting_copy"
                                    error={errors.hero_supporting_copy}
                                >
                                    <textarea
                                        id="hero_supporting_copy"
                                        rows={2}
                                        value={data.hero_supporting_copy}
                                        onChange={(e) => setData('hero_supporting_copy', e.target.value)}
                                        className={`${inputClasses} resize-none`}
                                    />
                                </Field>
                                <Field
                                    label="Recent-work note (below the buttons)"
                                    htmlFor="hero_recent_work_note"
                                    error={errors.hero_recent_work_note}
                                >
                                    <Input
                                        id="hero_recent_work_note"
                                        className={inputClasses}
                                        value={data.hero_recent_work_note}
                                        onChange={(e) => setData('hero_recent_work_note', e.target.value)}
                                    />
                                </Field>
                            </div>

                            <aside className="neu flex flex-col gap-5 rounded-[16px] p-7 lg:sticky lg:top-6">
                                <VisibilityToggle
                                    label="Show the hero section"
                                    checked={data.hero_visible}
                                    onChange={(v) => setData('hero_visible', v)}
                                />
                                <MediaPicker
                                    label="Hero portrait/image"
                                    value={data.hero_image_path}
                                    onChange={(path) => setData('hero_image_path', path)}
                                    error={errors.hero_image_path}
                                />
                                <Field
                                    label="Image alt text"
                                    htmlFor="hero_image_alt"
                                    error={errors.hero_image_alt}
                                >
                                    <Input
                                        id="hero_image_alt"
                                        className={inputClasses}
                                        value={data.hero_image_alt}
                                        onChange={(e) => setData('hero_image_alt', e.target.value)}
                                    />
                                </Field>
                                <Field label="Primary button label" htmlFor="hero_primary_cta_label">
                                    <Input
                                        id="hero_primary_cta_label"
                                        className={inputClasses}
                                        value={data.hero_primary_cta_label}
                                        onChange={(e) => setData('hero_primary_cta_label', e.target.value)}
                                    />
                                </Field>
                                <Field label="Primary button link" htmlFor="hero_primary_cta_href">
                                    <Input
                                        id="hero_primary_cta_href"
                                        className={inputClasses}
                                        value={data.hero_primary_cta_href}
                                        onChange={(e) => setData('hero_primary_cta_href', e.target.value)}
                                    />
                                </Field>
                                <Field label="Secondary link label" htmlFor="hero_secondary_cta_label">
                                    <Input
                                        id="hero_secondary_cta_label"
                                        className={inputClasses}
                                        value={data.hero_secondary_cta_label}
                                        onChange={(e) => setData('hero_secondary_cta_label', e.target.value)}
                                    />
                                </Field>
                                <Field label="Secondary link href" htmlFor="hero_secondary_cta_href">
                                    <Input
                                        id="hero_secondary_cta_href"
                                        className={inputClasses}
                                        value={data.hero_secondary_cta_href}
                                        onChange={(e) => setData('hero_secondary_cta_href', e.target.value)}
                                    />
                                </Field>
                            </aside>
                        </div>
                    </TabsContent>

                    <TabsContent value="sections">
                        <div className="neu flex flex-col gap-4 rounded-[16px] p-7">
                            <p className="text-sm text-muted">
                                Turn homepage sections on or off. Content for Capabilities, Process, Why KMD
                                and the tools wall comes from Services/Technologies elsewhere in the portal.
                            </p>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <VisibilityToggle
                                    label="What we build (Capabilities)"
                                    checked={data.capabilities_visible}
                                    onChange={(v) => setData('capabilities_visible', v)}
                                />
                                <VisibilityToggle
                                    label="How we work (Process)"
                                    checked={data.process_visible}
                                    onChange={(v) => setData('process_visible', v)}
                                />
                                <VisibilityToggle
                                    label="Why work with KMD"
                                    checked={data.whykmd_visible}
                                    onChange={(v) => setData('whykmd_visible', v)}
                                />
                                <VisibilityToggle
                                    label="Tools wall"
                                    checked={data.techwall_visible}
                                    onChange={(v) => setData('techwall_visible', v)}
                                />
                                <VisibilityToggle
                                    label="Products showcase"
                                    checked={data.products_visible}
                                    onChange={(v) => setData('products_visible', v)}
                                />
                            </div>
                        </div>
                    </TabsContent>

                    <TabsContent value="work">
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
                            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field label="Heading" htmlFor="work_heading">
                                        <Input
                                            id="work_heading"
                                            className={inputClasses}
                                            value={data.work_heading}
                                            onChange={(e) => setData('work_heading', e.target.value)}
                                        />
                                    </Field>
                                    <Field
                                        label="Number shown"
                                        htmlFor="work_count"
                                        error={errors.work_count}
                                    >
                                        <Input
                                            id="work_count"
                                            type="number"
                                            min={1}
                                            max={6}
                                            className={inputClasses}
                                            value={data.work_count}
                                            onChange={(e) => setData('work_count', Number(e.target.value))}
                                        />
                                    </Field>
                                </div>
                                <Field label="Description" htmlFor="work_description">
                                    <Input
                                        id="work_description"
                                        className={inputClasses}
                                        value={data.work_description}
                                        onChange={(e) => setData('work_description', e.target.value)}
                                    />
                                </Field>
                            </div>

                            <aside className="neu flex flex-col gap-5 rounded-[16px] p-7 lg:sticky lg:top-6">
                                <VisibilityToggle
                                    label="Show the Recent work section"
                                    checked={data.work_visible}
                                    onChange={(v) => setData('work_visible', v)}
                                />
                                <div>
                                    <p className="mb-2 text-sm font-medium text-ink">
                                        Featured projects (optional — leave empty to show the most recent
                                        automatically)
                                    </p>
                                    <div className="flex flex-wrap gap-2">
                                        {projects.map((project) => {
                                            const active = data.work_project_ids.includes(project.id);
                                            return (
                                                <button
                                                    key={project.id}
                                                    type="button"
                                                    onClick={() => toggleId('work_project_ids', project.id)}
                                                    className={`rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                                                        active
                                                            ? 'border-accent bg-accent/10 text-accent'
                                                            : 'border-divider text-muted hover:text-ink'
                                                    }`}
                                                >
                                                    {project.name}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>
                            </aside>
                        </div>
                    </TabsContent>

                    <TabsContent value="trust">
                        <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                            <VisibilityToggle
                                label="Show the Evidence section"
                                checked={data.trust_visible}
                                onChange={(v) => setData('trust_visible', v)}
                            />
                            <div className="grid gap-5 sm:grid-cols-2">
                                <Field label="Heading" htmlFor="trust_heading">
                                    <Input
                                        id="trust_heading"
                                        className={inputClasses}
                                        value={data.trust_heading}
                                        onChange={(e) => setData('trust_heading', e.target.value)}
                                    />
                                </Field>
                                <Field label="Description" htmlFor="trust_description">
                                    <Input
                                        id="trust_description"
                                        className={inputClasses}
                                        value={data.trust_description}
                                        onChange={(e) => setData('trust_description', e.target.value)}
                                    />
                                </Field>
                            </div>
                            <p className="text-xs text-dim">
                                The individual proof points are managed under Trust items in the sidebar.
                            </p>
                        </div>
                    </TabsContent>

                    <TabsContent value="testimonials">
                        <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                            <VisibilityToggle
                                label="Show the testimonials section"
                                checked={data.testimonials_visible}
                                onChange={(v) => setData('testimonials_visible', v)}
                            />
                            <Field label="Heading" htmlFor="testimonials_heading">
                                <Input
                                    id="testimonials_heading"
                                    className={inputClasses}
                                    value={data.testimonials_heading}
                                    onChange={(e) => setData('testimonials_heading', e.target.value)}
                                />
                            </Field>
                            <div>
                                <p className="mb-2 text-sm font-medium text-ink">
                                    Selected testimonials (optional — leave empty to show all featured,
                                    published ones)
                                </p>
                                {testimonials.length === 0 && (
                                    <p className="text-sm text-muted">
                                        No testimonials yet — add some from the Testimonials manager first.
                                    </p>
                                )}
                                <div className="flex flex-wrap gap-2">
                                    {testimonials.map((testimonial) => {
                                        const active = data.testimonial_ids.includes(testimonial.id);
                                        return (
                                            <button
                                                key={testimonial.id}
                                                type="button"
                                                onClick={() => toggleId('testimonial_ids', testimonial.id)}
                                                className={`rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                                                    active
                                                        ? 'border-accent bg-accent/10 text-accent'
                                                        : 'border-divider text-muted hover:text-ink'
                                                }`}
                                            >
                                                {testimonial.author}
                                                {testimonial.company ? ` · ${testimonial.company}` : ''}
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        </div>
                    </TabsContent>

                    <TabsContent value="faq">
                        <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                            <VisibilityToggle
                                label="Show the FAQ section"
                                checked={data.faq_visible}
                                onChange={(v) => setData('faq_visible', v)}
                            />
                            <Field label="Heading" htmlFor="faq_heading">
                                <Input
                                    id="faq_heading"
                                    className={inputClasses}
                                    value={data.faq_heading}
                                    onChange={(e) => setData('faq_heading', e.target.value)}
                                />
                            </Field>
                            <div>
                                <p className="mb-2 text-sm font-medium text-ink">
                                    Selected FAQs (optional — leave empty to show all global FAQs)
                                </p>
                                {faqs.length === 0 && (
                                    <p className="text-sm text-muted">
                                        No global FAQs yet — add some from the FAQs manager first.
                                    </p>
                                )}
                                <div className="flex flex-wrap gap-2">
                                    {faqs.map((faq) => {
                                        const active = data.faq_ids.includes(faq.id);
                                        return (
                                            <button
                                                key={faq.id}
                                                type="button"
                                                onClick={() => toggleId('faq_ids', faq.id)}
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
                            </div>
                        </div>
                    </TabsContent>

                    <TabsContent value="cta">
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
                            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                                <Field label="Heading" htmlFor="cta_heading">
                                    <Input
                                        id="cta_heading"
                                        className={inputClasses}
                                        value={data.cta_heading}
                                        onChange={(e) => setData('cta_heading', e.target.value)}
                                    />
                                </Field>
                                <Field label="Supporting copy" htmlFor="cta_copy">
                                    <textarea
                                        id="cta_copy"
                                        rows={2}
                                        value={data.cta_copy}
                                        onChange={(e) => setData('cta_copy', e.target.value)}
                                        className={`${inputClasses} resize-none`}
                                    />
                                </Field>
                            </div>

                            <aside className="neu flex flex-col gap-5 rounded-[16px] p-7 lg:sticky lg:top-6">
                                <VisibilityToggle
                                    label="Show the closing CTA band"
                                    checked={data.cta_visible}
                                    onChange={(v) => setData('cta_visible', v)}
                                />
                                <Field label="Button label" htmlFor="cta_button_label">
                                    <Input
                                        id="cta_button_label"
                                        className={inputClasses}
                                        value={data.cta_button_label}
                                        onChange={(e) => setData('cta_button_label', e.target.value)}
                                    />
                                </Field>
                                <Field label="Button link" htmlFor="cta_button_href">
                                    <Input
                                        id="cta_button_href"
                                        className={inputClasses}
                                        value={data.cta_button_href}
                                        onChange={(e) => setData('cta_button_href', e.target.value)}
                                    />
                                </Field>
                            </aside>
                        </div>
                    </TabsContent>
                </Tabs>
            </form>
        </PortalLayout>
    );
}
