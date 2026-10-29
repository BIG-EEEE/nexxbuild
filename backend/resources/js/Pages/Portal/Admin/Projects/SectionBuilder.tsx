import { router } from '@inertiajs/react';
import { ChevronDown, ChevronUp, Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { MediaPicker } from '@/components/media/MediaPicker';
import {
    type ProjectMetric,
    type ProjectSection,
    type ProjectSectionType,
    type ProjectTimelineEntry,
} from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const TYPE_LABELS: Record<ProjectSectionType, string> = {
    gallery: 'Gallery',
    image_text: 'Image + text',
    full_bleed_image: 'Full-bleed image',
    metrics: 'Metrics',
    testimonial: 'Testimonial placement',
    timeline: 'Timeline',
    cta: 'CTA override',
    custom: 'Custom',
};

/**
 * Repeatable structured items — metrics/timeline entries — with per-field
 * inputs and add/remove rows, rather than a "label: value" line-parser
 * textarea. Keeps the optional fields (context/source, date/status)
 * genuinely optional instead of forcing a delimiter format on them.
 */
function MetricsFields({
    content,
    onChange,
}: {
    content: Record<string, unknown>;
    onChange: (content: Record<string, unknown>) => void;
}) {
    const items = Array.isArray(content.items) ? (content.items as ProjectMetric[]) : [];

    function update(index: number, patch: Partial<ProjectMetric>) {
        const next = items.map((item, i) => (i === index ? { ...item, ...patch } : item));
        onChange({ ...content, items: next });
    }

    function remove(index: number) {
        onChange({ ...content, items: items.filter((_, i) => i !== index) });
    }

    function add() {
        onChange({ ...content, items: [...items, { metric: '', label: '', context: '', source: '' }] });
    }

    return (
        <div className="flex flex-col gap-3">
            {items.map((item, i) => (
                <div
                    key={i}
                    className="neu-subtle grid grid-cols-1 gap-2 rounded-[12px] p-3 sm:grid-cols-[1fr_1fr_auto]"
                >
                    <input
                        className={inputClasses}
                        value={item.metric}
                        onChange={(e) => update(i, { metric: e.target.value })}
                        placeholder="Metric (e.g. 4 integrations)"
                    />
                    <input
                        className={inputClasses}
                        value={item.label}
                        onChange={(e) => update(i, { label: e.target.value })}
                        placeholder="Label (e.g. Third-party systems connected)"
                    />
                    <button
                        type="button"
                        onClick={() => remove(i)}
                        className="flex h-9 w-9 items-center justify-center justify-self-end rounded-[10px] text-dim hover:bg-canvas hover:text-red-500 sm:justify-self-auto"
                        aria-label="Remove metric"
                    >
                        <X size={15} />
                    </button>
                    <input
                        className={`${inputClasses} sm:col-span-2`}
                        value={item.context ?? ''}
                        onChange={(e) => update(i, { context: e.target.value })}
                        placeholder="Context (optional)"
                    />
                    <input
                        className={inputClasses}
                        value={item.source ?? ''}
                        onChange={(e) => update(i, { source: e.target.value })}
                        placeholder="Source (optional, e.g. Self-reported)"
                    />
                </div>
            ))}
            <button
                type="button"
                onClick={add}
                className="inline-flex w-fit items-center gap-1.5 text-sm text-accent hover:underline"
            >
                <Plus size={14} />
                Add metric
            </button>
        </div>
    );
}

function TimelineFields({
    content,
    onChange,
}: {
    content: Record<string, unknown>;
    onChange: (content: Record<string, unknown>) => void;
}) {
    const phases = Array.isArray(content.phases) ? (content.phases as ProjectTimelineEntry[]) : [];

    function update(index: number, patch: Partial<ProjectTimelineEntry>) {
        const next = phases.map((phase, i) => (i === index ? { ...phase, ...patch } : phase));
        onChange({ ...content, phases: next });
    }

    function remove(index: number) {
        onChange({ ...content, phases: phases.filter((_, i) => i !== index) });
    }

    function add() {
        onChange({
            ...content,
            phases: [...phases, { title: '', description: '', date: '', status: '' }],
        });
    }

    return (
        <div className="flex flex-col gap-3">
            {phases.map((phase, i) => (
                <div key={i} className="neu-subtle flex flex-col gap-2 rounded-[12px] p-3">
                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-[1fr_auto_auto]">
                        <input
                            className={inputClasses}
                            value={phase.title}
                            onChange={(e) => update(i, { title: e.target.value })}
                            placeholder="Phase title (e.g. Discovery)"
                        />
                        <input
                            className={inputClasses}
                            value={phase.date ?? ''}
                            onChange={(e) => update(i, { date: e.target.value })}
                            placeholder="Date (optional)"
                        />
                        <button
                            type="button"
                            onClick={() => remove(i)}
                            className="flex h-9 w-9 items-center justify-center rounded-[10px] text-dim hover:bg-canvas hover:text-red-500"
                            aria-label="Remove phase"
                        >
                            <X size={15} />
                        </button>
                    </div>
                    <textarea
                        rows={2}
                        className={`${inputClasses} resize-none`}
                        value={phase.description ?? ''}
                        onChange={(e) => update(i, { description: e.target.value })}
                        placeholder="Description (optional)"
                    />
                    <input
                        className={inputClasses}
                        value={phase.status ?? ''}
                        onChange={(e) => update(i, { status: e.target.value })}
                        placeholder="Status (optional, e.g. Completed)"
                    />
                </div>
            ))}
            <button
                type="button"
                onClick={add}
                className="inline-flex w-fit items-center gap-1.5 text-sm text-accent hover:underline"
            >
                <Plus size={14} />
                Add phase
            </button>
        </div>
    );
}

/**
 * Per-type content shape is small and closed (M4 §6) — each type gets its
 * own tiny field set rather than one giant JSON textarea, so an admin never
 * has to hand-write JSON to build a case study.
 */
/**
 * A gallery holds several images, so it can't reuse <MediaPicker> as a
 * single value/onChange pair the way image_text/full_bleed_image do — each
 * "Add image" click opens the picker to append one more path to the list,
 * with a thumbnail grid underneath for removing any of them.
 */
function GalleryImagesField({
    images,
    onChange,
}: {
    images: string[];
    onChange: (images: string[]) => void;
}) {
    return (
        <div className="flex flex-col gap-3">
            <p className="text-sm font-medium text-ink">Images</p>
            {images.length > 0 && (
                <div className="grid grid-cols-3 gap-2 sm:grid-cols-4">
                    {images.map((path, i) => (
                        <div
                            key={`${path}-${i}`}
                            className="group relative aspect-square overflow-hidden rounded-[10px] bg-canvas"
                        >
                            <img src={path} alt="" className="h-full w-full object-cover" />
                            <button
                                type="button"
                                onClick={() => onChange(images.filter((_, idx) => idx !== i))}
                                aria-label="Remove image"
                                className="absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-canvas/90 text-dim opacity-0 backdrop-blur-sm transition-opacity hover:text-red-500 group-hover:opacity-100"
                            >
                                <X size={12} />
                            </button>
                        </div>
                    ))}
                </div>
            )}
            <MediaPicker label="" value="" onChange={(path) => path && onChange([...images, path])} />
        </div>
    );
}

function ContentFields({
    type,
    content,
    onChange,
}: {
    type: ProjectSectionType;
    content: Record<string, unknown>;
    onChange: (content: Record<string, unknown>) => void;
}) {
    const str = (key: string) => (typeof content[key] === 'string' ? (content[key] as string) : '');

    switch (type) {
        case 'gallery':
            return (
                <GalleryImagesField
                    images={Array.isArray(content.images) ? (content.images as string[]) : []}
                    onChange={(images) => onChange({ ...content, images })}
                />
            );
        case 'image_text':
            return (
                <div className="grid gap-3 sm:grid-cols-2">
                    <MediaPicker
                        label="Image"
                        value={str('image')}
                        onChange={(path) => onChange({ ...content, image: path })}
                    />
                    <label className="flex flex-col gap-1.5 text-sm text-ink">
                        Heading
                        <input
                            className={inputClasses}
                            value={str('heading')}
                            onChange={(e) => onChange({ ...content, heading: e.target.value })}
                        />
                    </label>
                    <label className="col-span-full flex flex-col gap-1.5 text-sm text-ink">
                        Body
                        <textarea
                            rows={3}
                            className={`${inputClasses} resize-none`}
                            value={str('body')}
                            onChange={(e) => onChange({ ...content, body: e.target.value })}
                        />
                    </label>
                </div>
            );
        case 'full_bleed_image':
            return (
                <div className="grid gap-3 sm:grid-cols-2">
                    <MediaPicker
                        label="Image"
                        value={str('image')}
                        onChange={(path) => onChange({ ...content, image: path })}
                    />
                    <label className="flex flex-col gap-1.5 text-sm text-ink">
                        Caption (optional)
                        <input
                            className={inputClasses}
                            value={str('caption')}
                            onChange={(e) => onChange({ ...content, caption: e.target.value })}
                        />
                    </label>
                </div>
            );
        case 'metrics':
            return <MetricsFields content={content} onChange={onChange} />;
        case 'timeline':
            return <TimelineFields content={content} onChange={onChange} />;
        case 'testimonial':
            return (
                <p className="text-sm text-muted">
                    Shows the project&apos;s testimonial (added in the Testimonials tab) at this point in the
                    story. No extra content needed — this block is just a placement marker.
                </p>
            );
        case 'cta':
            return (
                <div className="grid gap-3 sm:grid-cols-2">
                    <label className="flex flex-col gap-1.5 text-sm text-ink">
                        Heading
                        <input
                            className={inputClasses}
                            value={str('heading')}
                            onChange={(e) => onChange({ ...content, heading: e.target.value })}
                        />
                    </label>
                    <label className="flex flex-col gap-1.5 text-sm text-ink">
                        Action label
                        <input
                            className={inputClasses}
                            value={str('action')}
                            onChange={(e) => onChange({ ...content, action: e.target.value })}
                        />
                    </label>
                </div>
            );
        case 'custom':
        default:
            return (
                <label className="flex flex-col gap-1.5 text-sm text-ink">
                    Heading
                    <input
                        className={inputClasses}
                        value={str('heading')}
                        onChange={(e) => onChange({ ...content, heading: e.target.value })}
                    />
                    <span className="mt-2">Body</span>
                    <textarea
                        rows={3}
                        className={`${inputClasses} resize-none`}
                        value={str('body')}
                        onChange={(e) => onChange({ ...content, body: e.target.value })}
                    />
                </label>
            );
    }
}

function SectionRow({
    projectSlug,
    section,
    isFirst,
    isLast,
    onMove,
}: {
    projectSlug: string;
    section: ProjectSection;
    isFirst: boolean;
    isLast: boolean;
    onMove: (sectionId: number, direction: -1 | 1) => void;
}) {
    const [content, setContent] = useState(section.content);
    const [dirty, setDirty] = useState(false);

    function save() {
        // content is arbitrary per-block JSON (strings/arrays/objects) —
        // round-tripping through JSON gives Inertia's request body a type
        // it accepts without widening this component's props to `any`.
        const payload = JSON.parse(JSON.stringify({ type: section.type, content, order: section.order }));
        router.put(`/portal/admin/website/projects/${projectSlug}/sections/${section.id}`, payload, {
            preserveScroll: true,
            onSuccess: () => setDirty(false),
        });
    }

    function remove() {
        if (!confirm('Remove this section?')) return;
        router.delete(`/portal/admin/website/projects/${projectSlug}/sections/${section.id}`, {
            preserveScroll: true,
        });
    }

    return (
        <details className="neu-subtle rounded-[14px] p-4">
            <summary className="flex cursor-pointer list-none items-center justify-between gap-3 [&::-webkit-details-marker]:hidden">
                <span className="flex items-center gap-3">
                    <span className="font-mono text-xs text-dim">
                        {String(section.order).padStart(2, '0')}
                    </span>
                    <span className="font-medium">{TYPE_LABELS[section.type]}</span>
                </span>
                <span className="flex items-center gap-1">
                    <button
                        type="button"
                        disabled={isFirst}
                        onClick={(e) => {
                            e.preventDefault();
                            onMove(section.id, -1);
                        }}
                        className="flex h-7 w-7 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                        aria-label="Move up"
                    >
                        <ChevronUp size={14} />
                    </button>
                    <button
                        type="button"
                        disabled={isLast}
                        onClick={(e) => {
                            e.preventDefault();
                            onMove(section.id, 1);
                        }}
                        className="flex h-7 w-7 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                        aria-label="Move down"
                    >
                        <ChevronDown size={14} />
                    </button>
                    <button
                        type="button"
                        onClick={(e) => {
                            e.preventDefault();
                            remove();
                        }}
                        className="flex h-7 w-7 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                        aria-label="Remove section"
                    >
                        <Trash2 size={14} />
                    </button>
                </span>
            </summary>
            <div className="mt-4 flex flex-col gap-3 border-t border-divider pt-4">
                <ContentFields
                    type={section.type}
                    content={content}
                    onChange={(next) => {
                        setContent(next);
                        setDirty(true);
                    }}
                />
                {dirty && (
                    <Button type="button" size="sm" onClick={save} className="w-fit">
                        Save section
                    </Button>
                )}
            </div>
        </details>
    );
}

export function SectionBuilder({
    projectSlug,
    sections,
}: {
    projectSlug: string;
    sections: ProjectSection[];
}) {
    const [newType, setNewType] = useState<ProjectSectionType>('image_text');

    function addSection() {
        router.post(
            `/portal/admin/website/projects/${projectSlug}/sections`,
            { type: newType, content: {}, order: sections.length },
            { preserveScroll: true },
        );
    }

    function moveSection(sectionId: number, direction: -1 | 1) {
        const ids = sections.map((s) => s.id);
        const index = ids.indexOf(sectionId);
        const swapWith = index + direction;
        if (swapWith < 0 || swapWith >= ids.length) return;

        [ids[index], ids[swapWith]] = [ids[swapWith], ids[index]];

        router.post(
            `/portal/admin/website/projects/${projectSlug}/sections-reorder`,
            { order: ids },
            { preserveScroll: true },
        );
    }

    return (
        <div className="flex flex-col gap-4">
            <p className="text-sm text-muted">
                The story between the fixed challenge/strategy/results narrative — add only the blocks a given
                project actually needs.
            </p>

            <div className="flex flex-col gap-3">
                {sections.length === 0 && (
                    <p className="neu-subtle rounded-[14px] p-5 text-sm text-muted">
                        No sections yet — add one below.
                    </p>
                )}
                {sections.map((section, i) => (
                    <SectionRow
                        key={section.id}
                        projectSlug={projectSlug}
                        section={section}
                        isFirst={i === 0}
                        isLast={i === sections.length - 1}
                        onMove={moveSection}
                    />
                ))}
            </div>

            <div className="neu-subtle flex flex-wrap items-center gap-3 rounded-[14px] p-4">
                <select
                    className={inputClasses}
                    style={{ width: 'auto' }}
                    value={newType}
                    onChange={(e) => setNewType(e.target.value as ProjectSectionType)}
                >
                    {Object.entries(TYPE_LABELS).map(([value, label]) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </select>
                <Button type="button" size="sm" onClick={addSection}>
                    Add block
                </Button>
            </div>
        </div>
    );
}
