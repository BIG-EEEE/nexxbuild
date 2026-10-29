import { Plus, Trash2 } from 'lucide-react';
import { type ComponentType } from 'react';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { MediaPicker } from '@/components/media/MediaPicker';
import { IconPicker } from '@/components/icons/IconPicker';
import { RichTextInput } from '@/components/blog/editor/RichTextInput';
import {
    type Block,
    type ButtonData,
    type CalloutData,
    type CardGridData,
    type CarouselData,
    type ColumnsData,
    type CtaData,
    type EmbedData,
    type FaqData,
    type GalleryData,
    type HeadingData,
    type HeroData,
    type ImageData,
    type ImageTextData,
    type ListData,
    type LogoCloudData,
    type ParagraphData,
    type QuoteData,
    type RelatedProductsData,
    type RelatedProjectsData,
    type RelatedServicesData,
    type StatsData,
    type TableData,
    type TabsData,
    type TestimonialsData,
    type FormBlockData,
    type TimelineData,
    type VideoData,
} from '@/types/blocks';

/**
 * Per-block editing forms — the "Block" tab's content, one component per
 * type keyed off the same registry BlockCatalog uses. Each editor is only
 * responsible for producing a plausible payload; BlockSanitizer owns the
 * actual validation on save (M13.1 §16), so these stay simple.
 */

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export interface EditorResources {
    services: { id: number; slug: string; name: string }[];
    projects: { id: number; slug: string; name: string }[];
    products: { id: number; slug: string; name: string }[];
    testimonials: { id: number; name: string }[];
    forms: { id: number; name: string }[];
}

interface EditorProps<T> {
    data: T;
    onChange: (data: T) => void;
    resources: EditorResources;
}

function ParagraphEditor({ data, onChange }: EditorProps<ParagraphData>) {
    return (
        <Field label="Text" htmlFor="block-html">
            <RichTextInput id="block-html" value={data.html} onChange={(html) => onChange({ html })} />
        </Field>
    );
}

function HeadingEditor({ data, onChange }: EditorProps<HeadingData>) {
    return (
        <div className="flex flex-col gap-4">
            <Field label="Level" htmlFor="block-level">
                <select
                    id="block-level"
                    className={inputClasses}
                    value={data.level}
                    onChange={(e) => onChange({ ...data, level: Number(e.target.value) as 2 | 3 | 4 })}
                >
                    <option value={2}>H2</option>
                    <option value={3}>H3</option>
                    <option value={4}>H4</option>
                </select>
            </Field>
            <Field label="Text" htmlFor="block-text">
                <Input
                    id="block-text"
                    className={inputClasses}
                    value={data.text}
                    onChange={(e) => onChange({ ...data, text: e.target.value })}
                />
            </Field>
        </div>
    );
}

function ListEditor({ data, onChange }: EditorProps<ListData>) {
    function setItem(i: number, value: string) {
        onChange({ ...data, items: data.items.map((item, idx) => (idx === i ? value : item)) });
    }

    return (
        <div className="flex flex-col gap-4">
            <Field label="Style" htmlFor="block-style">
                <select
                    id="block-style"
                    className={inputClasses}
                    value={data.style}
                    onChange={(e) => onChange({ ...data, style: e.target.value as ListData['style'] })}
                >
                    <option value="bullet">Bullet</option>
                    <option value="numbered">Numbered</option>
                    <option value="checklist">Checklist</option>
                </select>
            </Field>
            <div className="flex flex-col gap-2">
                <p className="text-sm font-medium text-ink">Items</p>
                {data.items.map((item, i) => (
                    <div key={i} className="flex items-center gap-2">
                        <Input
                            className={inputClasses}
                            value={item}
                            onChange={(e) => setItem(i, e.target.value)}
                            aria-label={`Item ${i + 1}`}
                        />
                        <button
                            type="button"
                            onClick={() =>
                                onChange({ ...data, items: data.items.filter((_, idx) => idx !== i) })
                            }
                            className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                            aria-label="Remove item"
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                ))}
                <Button
                    type="button"
                    variant="secondary"
                    size="sm"
                    onClick={() => onChange({ ...data, items: [...data.items, ''] })}
                    className="self-start"
                >
                    <Plus size={14} />
                    Add item
                </Button>
            </div>
        </div>
    );
}

function QuoteEditor({ data, onChange }: EditorProps<QuoteData>) {
    return (
        <div className="flex flex-col gap-4">
            <Field label="Quote" htmlFor="block-text">
                <textarea
                    id="block-text"
                    rows={4}
                    className={`${inputClasses} resize-none`}
                    value={data.text}
                    onChange={(e) => onChange({ ...data, text: e.target.value })}
                />
            </Field>
            <Field label="Attribution (optional)" htmlFor="block-attribution">
                <Input
                    id="block-attribution"
                    className={inputClasses}
                    value={data.attribution ?? ''}
                    onChange={(e) => onChange({ ...data, attribution: e.target.value || null })}
                    placeholder="Person's name"
                />
            </Field>
            <Field label="Source (optional)" htmlFor="block-source">
                <Input
                    id="block-source"
                    className={inputClasses}
                    value={data.source ?? ''}
                    onChange={(e) => onChange({ ...data, source: e.target.value || null })}
                    placeholder="Publication or company"
                />
            </Field>
        </div>
    );
}

function CalloutEditor({ data, onChange }: EditorProps<CalloutData>) {
    return (
        <div className="flex flex-col gap-4">
            <Field label="Variant" htmlFor="block-variant">
                <select
                    id="block-variant"
                    className={inputClasses}
                    value={data.variant}
                    onChange={(e) => onChange({ ...data, variant: e.target.value as CalloutData['variant'] })}
                >
                    <option value="info">Info</option>
                    <option value="tip">Tip</option>
                    <option value="warning">Warning</option>
                    <option value="success">Success</option>
                    <option value="important">Important</option>
                </select>
            </Field>
            <Field label="Text" htmlFor="block-html">
                <RichTextInput
                    id="block-html"
                    value={data.html}
                    onChange={(html) => onChange({ ...data, html })}
                />
            </Field>
        </div>
    );
}

function FaqEditor({ data, onChange }: EditorProps<FaqData>) {
    function setItem(i: number, patch: Partial<{ question: string; answer: string }>) {
        onChange({ items: data.items.map((item, idx) => (idx === i ? { ...item, ...patch } : item)) });
    }

    return (
        <div className="flex flex-col gap-5">
            {data.items.map((item, i) => (
                <div key={i} className="flex flex-col gap-2 rounded-[12px] border border-divider p-3.5">
                    <div className="flex items-center justify-between gap-2">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Question {i + 1}
                        </p>
                        <button
                            type="button"
                            onClick={() => onChange({ items: data.items.filter((_, idx) => idx !== i) })}
                            className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                            aria-label="Remove question"
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                    <Input
                        className={inputClasses}
                        value={item.question}
                        onChange={(e) => setItem(i, { question: e.target.value })}
                        placeholder="Question"
                    />
                    <textarea
                        rows={3}
                        className={`${inputClasses} resize-none`}
                        value={item.answer}
                        onChange={(e) => setItem(i, { answer: e.target.value })}
                        placeholder="Answer"
                    />
                </div>
            ))}
            <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() => onChange({ items: [...data.items, { question: '', answer: '' }] })}
                className="self-start"
            >
                <Plus size={14} />
                Add question
            </Button>
        </div>
    );
}

function ImageEditor({ data, onChange }: EditorProps<ImageData>) {
    return (
        <div className="flex flex-col gap-4">
            <MediaPicker label="Image" value={data.src} onChange={(src) => onChange({ ...data, src })} />
            <Field label="Alt text" htmlFor="block-alt">
                <Input
                    id="block-alt"
                    className={inputClasses}
                    value={data.alt}
                    onChange={(e) => onChange({ ...data, alt: e.target.value })}
                    placeholder="Describe the image for screen readers and search engines"
                />
            </Field>
            <Field label="Caption (optional)" htmlFor="block-caption">
                <Input
                    id="block-caption"
                    className={inputClasses}
                    value={data.caption ?? ''}
                    onChange={(e) => onChange({ ...data, caption: e.target.value || null })}
                />
            </Field>
            <Field label="Credit (optional)" htmlFor="block-credit">
                <Input
                    id="block-credit"
                    className={inputClasses}
                    value={data.credit ?? ''}
                    onChange={(e) => onChange({ ...data, credit: e.target.value || null })}
                />
            </Field>
        </div>
    );
}

function GalleryEditor({ data, onChange }: EditorProps<GalleryData>) {
    function setImage(i: number, patch: Partial<GalleryData['images'][number]>) {
        onChange({ images: data.images.map((img, idx) => (idx === i ? { ...img, ...patch } : img)) });
    }

    return (
        <div className="flex flex-col gap-4">
            {data.images.map((img, i) => (
                <div key={i} className="flex flex-col gap-3 rounded-[12px] border border-divider p-3.5">
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Image {i + 1}
                        </p>
                        <button
                            type="button"
                            onClick={() => onChange({ images: data.images.filter((_, idx) => idx !== i) })}
                            className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                            aria-label="Remove image"
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                    <MediaPicker label="" value={img.src} onChange={(src) => setImage(i, { src })} />
                    <Input
                        className={inputClasses}
                        value={img.alt}
                        onChange={(e) => setImage(i, { alt: e.target.value })}
                        placeholder="Alt text"
                    />
                    <Input
                        className={inputClasses}
                        value={img.caption ?? ''}
                        onChange={(e) => setImage(i, { caption: e.target.value || null })}
                        placeholder="Caption (optional)"
                    />
                </div>
            ))}
            <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() => onChange({ images: [...data.images, { src: '', alt: '', caption: null }] })}
                className="self-start"
            >
                <Plus size={14} />
                Add image
            </Button>
        </div>
    );
}

function VideoEditor({ data, onChange }: EditorProps<VideoData>) {
    return (
        <div className="flex flex-col gap-4">
            <Field label="Video URL" htmlFor="block-url">
                <Input
                    id="block-url"
                    className={inputClasses}
                    value={data.url}
                    onChange={(e) =>
                        onChange({
                            ...data,
                            url: e.target.value,
                            provider: /vimeo\.com/i.test(e.target.value) ? 'vimeo' : 'youtube',
                        })
                    }
                    placeholder="https://www.youtube.com/watch?v=… or https://vimeo.com/…"
                />
                <p className="text-xs text-dim">YouTube and Vimeo links only.</p>
            </Field>
            <Field label="Caption (optional)" htmlFor="block-caption">
                <Input
                    id="block-caption"
                    className={inputClasses}
                    value={data.caption ?? ''}
                    onChange={(e) => onChange({ ...data, caption: e.target.value || null })}
                />
            </Field>
        </div>
    );
}

function EmbedEditor({ data, onChange }: EditorProps<EmbedData>) {
    return (
        <Field label="Embed URL" htmlFor="block-url">
            <Input
                id="block-url"
                className={inputClasses}
                value={data.url}
                onChange={(e) =>
                    onChange({
                        provider: /vimeo\.com/i.test(e.target.value) ? 'vimeo' : 'youtube',
                        url: e.target.value,
                    })
                }
                placeholder="https://www.youtube.com/watch?v=… or https://vimeo.com/…"
            />
            <p className="text-xs text-dim">YouTube and Vimeo links only.</p>
        </Field>
    );
}

function TableEditor({ data, onChange }: EditorProps<TableData>) {
    const columnCount = data.headers.length;

    function setHeader(i: number, value: string) {
        onChange({ ...data, headers: data.headers.map((h, idx) => (idx === i ? value : h)) });
    }

    function setCell(row: number, col: number, value: string) {
        onChange({
            ...data,
            rows: data.rows.map((r, ri) => (ri === row ? r.map((c, ci) => (ci === col ? value : c)) : r)),
        });
    }

    function addColumn() {
        onChange({
            headers: [...data.headers, ''],
            rows: data.rows.map((r) => [...r, '']),
        });
    }

    function removeColumn(i: number) {
        onChange({
            headers: data.headers.filter((_, idx) => idx !== i),
            rows: data.rows.map((r) => r.filter((_, idx) => idx !== i)),
        });
    }

    function addRow() {
        onChange({ ...data, rows: [...data.rows, Array.from({ length: columnCount }, () => '')] });
    }

    function removeRow(i: number) {
        onChange({ ...data, rows: data.rows.filter((_, idx) => idx !== i) });
    }

    return (
        <div className="flex flex-col gap-3">
            <div className="overflow-x-auto">
                <table className="w-full border-separate border-spacing-1.5">
                    <thead>
                        <tr>
                            {data.headers.map((h, i) => (
                                <th key={i}>
                                    <div className="flex items-center gap-1">
                                        <Input
                                            className={`${inputClasses} min-w-[9rem]`}
                                            value={h}
                                            onChange={(e) => setHeader(i, e.target.value)}
                                            placeholder={`Column ${i + 1}`}
                                        />
                                        <button
                                            type="button"
                                            onClick={() => removeColumn(i)}
                                            className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                                            aria-label="Remove column"
                                        >
                                            <Trash2 size={13} />
                                        </button>
                                    </div>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {data.rows.map((row, ri) => (
                            <tr key={ri}>
                                {row.map((cell, ci) => (
                                    <td key={ci}>
                                        <Input
                                            className={`${inputClasses} min-w-[9rem]`}
                                            value={cell}
                                            onChange={(e) => setCell(ri, ci, e.target.value)}
                                        />
                                    </td>
                                ))}
                                <td>
                                    <button
                                        type="button"
                                        onClick={() => removeRow(ri)}
                                        className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                                        aria-label="Remove row"
                                    >
                                        <Trash2 size={13} />
                                    </button>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <div className="flex gap-2">
                <Button type="button" variant="secondary" size="sm" onClick={addColumn}>
                    <Plus size={14} />
                    Column
                </Button>
                <Button type="button" variant="secondary" size="sm" onClick={addRow}>
                    <Plus size={14} />
                    Row
                </Button>
            </div>
        </div>
    );
}

function ButtonEditor({ data, onChange }: EditorProps<ButtonData>) {
    return (
        <div className="flex flex-col gap-4">
            <Field label="Label" htmlFor="block-label">
                <Input
                    id="block-label"
                    className={inputClasses}
                    value={data.label}
                    onChange={(e) => onChange({ ...data, label: e.target.value })}
                />
            </Field>
            <Field label="URL" htmlFor="block-url">
                <Input
                    id="block-url"
                    className={inputClasses}
                    value={data.url}
                    onChange={(e) => onChange({ ...data, url: e.target.value })}
                    placeholder="/contact or https://…"
                />
            </Field>
            <Field label="Style" htmlFor="block-variant">
                <select
                    id="block-variant"
                    className={inputClasses}
                    value={data.variant}
                    onChange={(e) => onChange({ ...data, variant: e.target.value as ButtonData['variant'] })}
                >
                    <option value="primary">Primary</option>
                    <option value="secondary">Secondary</option>
                </select>
            </Field>
            <label className="flex items-center gap-2 text-sm text-ink">
                <input
                    type="checkbox"
                    checked={data.newTab}
                    onChange={(e) => onChange({ ...data, newTab: e.target.checked })}
                />
                Open in a new tab
            </label>
        </div>
    );
}

function ImageTextEditor({ data, onChange }: EditorProps<ImageTextData>) {
    return (
        <div className="flex flex-col gap-4">
            <MediaPicker
                label="Image"
                value={data.image ?? ''}
                onChange={(image) => onChange({ ...data, image: image || null })}
            />
            <Field label="Image alt text" htmlFor="block-alt">
                <Input
                    id="block-alt"
                    className={inputClasses}
                    value={data.imageAlt}
                    onChange={(e) => onChange({ ...data, imageAlt: e.target.value })}
                />
            </Field>
            <Field label="Image position" htmlFor="block-position">
                <select
                    id="block-position"
                    className={inputClasses}
                    value={data.imagePosition}
                    onChange={(e) => onChange({ ...data, imagePosition: e.target.value as 'left' | 'right' })}
                >
                    <option value="left">Left</option>
                    <option value="right">Right</option>
                </select>
            </Field>
            <Field label="Heading" htmlFor="block-heading">
                <Input
                    id="block-heading"
                    className={inputClasses}
                    value={data.heading}
                    onChange={(e) => onChange({ ...data, heading: e.target.value })}
                />
            </Field>
            <Field label="Text" htmlFor="block-html">
                <RichTextInput
                    id="block-html"
                    value={data.html}
                    onChange={(html) => onChange({ ...data, html })}
                />
            </Field>
            <Field label="Button label (optional)" htmlFor="block-cta-label">
                <Input
                    id="block-cta-label"
                    className={inputClasses}
                    value={data.ctaLabel ?? ''}
                    onChange={(e) => onChange({ ...data, ctaLabel: e.target.value || null })}
                />
            </Field>
            <Field label="Button URL (optional)" htmlFor="block-cta-url">
                <Input
                    id="block-cta-url"
                    className={inputClasses}
                    value={data.ctaUrl ?? ''}
                    onChange={(e) => onChange({ ...data, ctaUrl: e.target.value || null })}
                />
            </Field>
        </div>
    );
}

function ColumnsEditor({ data, onChange }: EditorProps<ColumnsData>) {
    return (
        <div className="flex flex-col gap-6">
            {(['left', 'right'] as const).map((side) => (
                <div key={side} className="flex flex-col gap-3">
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                        {side === 'left' ? 'Left column' : 'Right column'}
                    </p>
                    <Input
                        className={inputClasses}
                        value={data[side].heading}
                        onChange={(e) =>
                            onChange({ ...data, [side]: { ...data[side], heading: e.target.value } })
                        }
                        placeholder="Heading"
                    />
                    <RichTextInput
                        value={data[side].html}
                        onChange={(html) => onChange({ ...data, [side]: { ...data[side], html } })}
                    />
                </div>
            ))}
        </div>
    );
}

function RelatedPicker({
    options,
    selected,
    onToggle,
}: {
    options: { id: number; name: string }[];
    selected: number[];
    onToggle: (id: number) => void;
}) {
    if (options.length === 0) {
        return <p className="text-sm text-muted">Nothing published yet to link to.</p>;
    }

    return (
        <div className="flex flex-col gap-1.5">
            {options.map((opt) => (
                <label
                    key={opt.id}
                    className="flex items-center gap-2.5 rounded-[10px] px-2.5 py-2 text-sm text-ink hover:bg-surface"
                >
                    <input
                        type="checkbox"
                        checked={selected.includes(opt.id)}
                        onChange={() => onToggle(opt.id)}
                    />
                    {opt.name}
                </label>
            ))}
        </div>
    );
}

function RelatedServicesEditor({ data, onChange, resources }: EditorProps<RelatedServicesData>) {
    return (
        <RelatedPicker
            options={resources.services}
            selected={data.service_ids}
            onToggle={(id) =>
                onChange({
                    service_ids: data.service_ids.includes(id)
                        ? data.service_ids.filter((x) => x !== id)
                        : [...data.service_ids, id],
                })
            }
        />
    );
}

function RelatedProjectsEditor({ data, onChange, resources }: EditorProps<RelatedProjectsData>) {
    return (
        <RelatedPicker
            options={resources.projects}
            selected={data.project_ids}
            onToggle={(id) =>
                onChange({
                    project_ids: data.project_ids.includes(id)
                        ? data.project_ids.filter((x) => x !== id)
                        : [...data.project_ids, id],
                })
            }
        />
    );
}

function RelatedProductsEditor({ data, onChange, resources }: EditorProps<RelatedProductsData>) {
    return (
        <RelatedPicker
            options={resources.products}
            selected={data.product_ids}
            onToggle={(id) =>
                onChange({
                    product_ids: data.product_ids.includes(id)
                        ? data.product_ids.filter((x) => x !== id)
                        : [...data.product_ids, id],
                })
            }
        />
    );
}

function HeroEditor({ data, onChange }: EditorProps<HeroData>) {
    return (
        <div className="flex flex-col gap-4">
            <Field label="Eyebrow (optional)" htmlFor="block-eyebrow">
                <Input
                    id="block-eyebrow"
                    className={inputClasses}
                    value={data.eyebrow}
                    onChange={(e) => onChange({ ...data, eyebrow: e.target.value })}
                />
            </Field>
            <Field label="Headline" htmlFor="block-headline">
                <Input
                    id="block-headline"
                    className={inputClasses}
                    value={data.headline}
                    onChange={(e) => onChange({ ...data, headline: e.target.value })}
                />
            </Field>
            <Field label="Subheading (optional)" htmlFor="block-subheading">
                <textarea
                    id="block-subheading"
                    rows={3}
                    className={`${inputClasses} resize-none`}
                    value={data.subheading}
                    onChange={(e) => onChange({ ...data, subheading: e.target.value })}
                />
            </Field>
            <MediaPicker
                label="Image (optional)"
                value={data.image ?? ''}
                onChange={(image) => onChange({ ...data, image: image || null })}
            />
            {data.image && (
                <Field label="Image alt text" htmlFor="block-image-alt">
                    <Input
                        id="block-image-alt"
                        className={inputClasses}
                        value={data.imageAlt}
                        onChange={(e) => onChange({ ...data, imageAlt: e.target.value })}
                    />
                </Field>
            )}
            <div className="grid grid-cols-2 gap-3">
                <Input
                    className={inputClasses}
                    value={data.primaryLabel ?? ''}
                    onChange={(e) => onChange({ ...data, primaryLabel: e.target.value || null })}
                    placeholder="Primary button label"
                />
                <Input
                    className={inputClasses}
                    value={data.primaryUrl ?? ''}
                    onChange={(e) => onChange({ ...data, primaryUrl: e.target.value || null })}
                    placeholder="Primary button URL"
                />
            </div>
            <div className="grid grid-cols-2 gap-3">
                <Input
                    className={inputClasses}
                    value={data.secondaryLabel ?? ''}
                    onChange={(e) => onChange({ ...data, secondaryLabel: e.target.value || null })}
                    placeholder="Secondary button label"
                />
                <Input
                    className={inputClasses}
                    value={data.secondaryUrl ?? ''}
                    onChange={(e) => onChange({ ...data, secondaryUrl: e.target.value || null })}
                    placeholder="Secondary button URL"
                />
            </div>
        </div>
    );
}

function CtaEditor({ data, onChange }: EditorProps<CtaData>) {
    return (
        <div className="flex flex-col gap-4">
            <Field label="Heading" htmlFor="block-heading">
                <Input
                    id="block-heading"
                    className={inputClasses}
                    value={data.heading}
                    onChange={(e) => onChange({ ...data, heading: e.target.value })}
                />
            </Field>
            <Field label="Copy (optional)" htmlFor="block-html">
                <RichTextInput
                    id="block-html"
                    value={data.html}
                    onChange={(html) => onChange({ ...data, html })}
                />
            </Field>
            <div className="grid grid-cols-2 gap-3">
                <Input
                    className={inputClasses}
                    value={data.buttonLabel ?? ''}
                    onChange={(e) => onChange({ ...data, buttonLabel: e.target.value || null })}
                    placeholder="Button label"
                />
                <Input
                    className={inputClasses}
                    value={data.buttonUrl ?? ''}
                    onChange={(e) => onChange({ ...data, buttonUrl: e.target.value || null })}
                    placeholder="Button URL"
                />
            </div>
        </div>
    );
}

function StatsEditor({ data, onChange }: EditorProps<StatsData>) {
    function setItem(i: number, patch: Partial<StatsData['items'][number]>) {
        onChange({ items: data.items.map((item, idx) => (idx === i ? { ...item, ...patch } : item)) });
    }

    return (
        <div className="flex flex-col gap-3">
            {data.items.map((item, i) => (
                <div key={i} className="flex items-center gap-2">
                    <Input
                        className={inputClasses}
                        value={item.value}
                        onChange={(e) => setItem(i, { value: e.target.value })}
                        placeholder="500+"
                    />
                    <Input
                        className={inputClasses}
                        value={item.label}
                        onChange={(e) => setItem(i, { label: e.target.value })}
                        placeholder="Projects shipped"
                    />
                    <button
                        type="button"
                        onClick={() => onChange({ items: data.items.filter((_, idx) => idx !== i) })}
                        className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                        aria-label="Remove stat"
                    >
                        <Trash2 size={14} />
                    </button>
                </div>
            ))}
            <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() => onChange({ items: [...data.items, { value: '', label: '' }] })}
                className="self-start"
            >
                <Plus size={14} />
                Add stat
            </Button>
        </div>
    );
}

function LogoCloudEditor({ data, onChange }: EditorProps<LogoCloudData>) {
    function setItem(i: number, patch: Partial<LogoCloudData['items'][number]>) {
        onChange({ items: data.items.map((item, idx) => (idx === i ? { ...item, ...patch } : item)) });
    }

    return (
        <div className="flex flex-col gap-4">
            {data.items.map((item, i) => (
                <div key={i} className="flex flex-col gap-3 rounded-[12px] border border-divider p-3.5">
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Logo {i + 1}
                        </p>
                        <button
                            type="button"
                            onClick={() => onChange({ items: data.items.filter((_, idx) => idx !== i) })}
                            className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                            aria-label="Remove logo"
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                    <MediaPicker label="" value={item.image} onChange={(image) => setItem(i, { image })} />
                    <Input
                        className={inputClasses}
                        value={item.alt}
                        onChange={(e) => setItem(i, { alt: e.target.value })}
                        placeholder="Alt text (company name)"
                    />
                    <Input
                        className={inputClasses}
                        value={item.url ?? ''}
                        onChange={(e) => setItem(i, { url: e.target.value || null })}
                        placeholder="Link URL (optional)"
                    />
                </div>
            ))}
            <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() => onChange({ items: [...data.items, { image: '', alt: '', url: null }] })}
                className="self-start"
            >
                <Plus size={14} />
                Add logo
            </Button>
        </div>
    );
}

function CardGridEditor({ data, onChange }: EditorProps<CardGridData>) {
    function setItem(i: number, patch: Partial<CardGridData['items'][number]>) {
        onChange({
            ...data,
            items: data.items.map((item, idx) => (idx === i ? { ...item, ...patch } : item)),
        });
    }

    return (
        <div className="flex flex-col gap-4">
            <Field label="Columns" htmlFor="block-columns">
                <select
                    id="block-columns"
                    className={inputClasses}
                    value={data.columns}
                    onChange={(e) => onChange({ ...data, columns: Number(e.target.value) as 2 | 3 | 4 })}
                >
                    <option value={2}>2</option>
                    <option value={3}>3</option>
                    <option value={4}>4</option>
                </select>
            </Field>
            {data.items.map((item, i) => (
                <div key={i} className="flex flex-col gap-3 rounded-[12px] border border-divider p-3.5">
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Card {i + 1}
                        </p>
                        <button
                            type="button"
                            onClick={() =>
                                onChange({ ...data, items: data.items.filter((_, idx) => idx !== i) })
                            }
                            className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                            aria-label="Remove card"
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                    <IconPicker
                        label=""
                        value={item.icon}
                        onChange={(icon) => setItem(i, { icon: icon || null })}
                    />
                    <Input
                        className={inputClasses}
                        value={item.heading}
                        onChange={(e) => setItem(i, { heading: e.target.value })}
                        placeholder="Heading"
                    />
                    <textarea
                        rows={2}
                        className={`${inputClasses} resize-none`}
                        value={item.text}
                        onChange={(e) => setItem(i, { text: e.target.value })}
                        placeholder="Text"
                    />
                    <div className="grid grid-cols-2 gap-2">
                        <Input
                            className={inputClasses}
                            value={item.label ?? ''}
                            onChange={(e) => setItem(i, { label: e.target.value || null })}
                            placeholder="Link label (optional)"
                        />
                        <Input
                            className={inputClasses}
                            value={item.url ?? ''}
                            onChange={(e) => setItem(i, { url: e.target.value || null })}
                            placeholder="Link URL (optional)"
                        />
                    </div>
                </div>
            ))}
            <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() =>
                    onChange({
                        ...data,
                        items: [...data.items, { icon: null, heading: '', text: '', url: null, label: null }],
                    })
                }
                className="self-start"
            >
                <Plus size={14} />
                Add card
            </Button>
        </div>
    );
}

function CarouselEditor({ data, onChange }: EditorProps<CarouselData>) {
    function setItem(i: number, patch: Partial<CarouselData['items'][number]>) {
        onChange({ items: data.items.map((item, idx) => (idx === i ? { ...item, ...patch } : item)) });
    }

    return (
        <div className="flex flex-col gap-4">
            {data.items.map((item, i) => (
                <div key={i} className="flex flex-col gap-3 rounded-[12px] border border-divider p-3.5">
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Slide {i + 1}
                        </p>
                        <button
                            type="button"
                            onClick={() => onChange({ items: data.items.filter((_, idx) => idx !== i) })}
                            className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                            aria-label="Remove slide"
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                    <MediaPicker label="" value={item.image} onChange={(image) => setItem(i, { image })} />
                    <Input
                        className={inputClasses}
                        value={item.alt}
                        onChange={(e) => setItem(i, { alt: e.target.value })}
                        placeholder="Alt text"
                    />
                    <Input
                        className={inputClasses}
                        value={item.heading ?? ''}
                        onChange={(e) => setItem(i, { heading: e.target.value || null })}
                        placeholder="Heading (optional)"
                    />
                    <Input
                        className={inputClasses}
                        value={item.text ?? ''}
                        onChange={(e) => setItem(i, { text: e.target.value || null })}
                        placeholder="Caption (optional)"
                    />
                </div>
            ))}
            <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() =>
                    onChange({ items: [...data.items, { image: '', alt: '', heading: null, text: null }] })
                }
                className="self-start"
            >
                <Plus size={14} />
                Add slide
            </Button>
        </div>
    );
}

function TabsEditor({ data, onChange }: EditorProps<TabsData>) {
    function setItem(i: number, patch: Partial<TabsData['items'][number]>) {
        onChange({ items: data.items.map((item, idx) => (idx === i ? { ...item, ...patch } : item)) });
    }

    return (
        <div className="flex flex-col gap-4">
            {data.items.map((item, i) => (
                <div key={i} className="flex flex-col gap-3 rounded-[12px] border border-divider p-3.5">
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Tab {i + 1}</p>
                        <button
                            type="button"
                            onClick={() => onChange({ items: data.items.filter((_, idx) => idx !== i) })}
                            className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                            aria-label="Remove tab"
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                    <Input
                        className={inputClasses}
                        value={item.label}
                        onChange={(e) => setItem(i, { label: e.target.value })}
                        placeholder="Tab label"
                    />
                    <Input
                        className={inputClasses}
                        value={item.heading}
                        onChange={(e) => setItem(i, { heading: e.target.value })}
                        placeholder="Panel heading (optional)"
                    />
                    <RichTextInput value={item.html} onChange={(html) => setItem(i, { html })} />
                </div>
            ))}
            <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() => onChange({ items: [...data.items, { label: '', heading: '', html: '' }] })}
                className="self-start"
            >
                <Plus size={14} />
                Add tab
            </Button>
        </div>
    );
}

function TimelineEditor({ data, onChange }: EditorProps<TimelineData>) {
    function setItem(i: number, patch: Partial<TimelineData['items'][number]>) {
        onChange({ items: data.items.map((item, idx) => (idx === i ? { ...item, ...patch } : item)) });
    }

    return (
        <div className="flex flex-col gap-4">
            {data.items.map((item, i) => (
                <div key={i} className="flex flex-col gap-3 rounded-[12px] border border-divider p-3.5">
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Step {i + 1}
                        </p>
                        <button
                            type="button"
                            onClick={() => onChange({ items: data.items.filter((_, idx) => idx !== i) })}
                            className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                            aria-label="Remove step"
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                    <Input
                        className={inputClasses}
                        value={item.date ?? ''}
                        onChange={(e) => setItem(i, { date: e.target.value || null })}
                        placeholder="Date (optional)"
                    />
                    <Input
                        className={inputClasses}
                        value={item.title}
                        onChange={(e) => setItem(i, { title: e.target.value })}
                        placeholder="Title"
                    />
                    <textarea
                        rows={2}
                        className={`${inputClasses} resize-none`}
                        value={item.text}
                        onChange={(e) => setItem(i, { text: e.target.value })}
                        placeholder="Text"
                    />
                </div>
            ))}
            <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() => onChange({ items: [...data.items, { title: '', date: null, text: '' }] })}
                className="self-start"
            >
                <Plus size={14} />
                Add step
            </Button>
        </div>
    );
}

function TestimonialsEditor({ data, onChange, resources }: EditorProps<TestimonialsData>) {
    return (
        <RelatedPicker
            options={resources.testimonials}
            selected={data.testimonial_ids}
            onToggle={(id) =>
                onChange({
                    testimonial_ids: data.testimonial_ids.includes(id)
                        ? data.testimonial_ids.filter((x) => x !== id)
                        : [...data.testimonial_ids, id],
                })
            }
        />
    );
}

function FormBlockEditor({ data, onChange, resources }: EditorProps<FormBlockData>) {
    if (resources.forms.length === 0) {
        return (
            <p className="text-sm text-muted">
                No forms yet — create one from Forms → New form, then come back to embed it here.
            </p>
        );
    }

    return (
        <Field label="Form" htmlFor="block-form-id">
            <select
                id="block-form-id"
                className={inputClasses}
                value={data.form_id || ''}
                onChange={(e) => onChange({ form_id: Number(e.target.value) })}
            >
                <option value="">Select a form…</option>
                {resources.forms.map((form) => (
                    <option key={form.id} value={form.id}>
                        {form.name}
                    </option>
                ))}
            </select>
        </Field>
    );
}

function DividerEditor() {
    return <p className="text-sm text-muted">A plain horizontal rule — nothing to configure.</p>;
}

export const BLOCK_EDITORS: Record<Block['type'], ComponentType<EditorProps<never>>> = {
    paragraph: ParagraphEditor,
    heading: HeadingEditor,
    list: ListEditor,
    quote: QuoteEditor,
    callout: CalloutEditor,
    faq: FaqEditor,
    image: ImageEditor,
    gallery: GalleryEditor,
    video: VideoEditor,
    embed: EmbedEditor,
    divider: DividerEditor,
    table: TableEditor,
    button: ButtonEditor,
    image_text: ImageTextEditor,
    columns: ColumnsEditor,
    related_services: RelatedServicesEditor,
    related_projects: RelatedProjectsEditor,
    related_products: RelatedProductsEditor,
    hero: HeroEditor,
    cta: CtaEditor,
    stats: StatsEditor,
    logo_cloud: LogoCloudEditor,
    card_grid: CardGridEditor,
    carousel: CarouselEditor,
    tabs: TabsEditor,
    timeline: TimelineEditor,
    testimonials: TestimonialsEditor,
    form: FormBlockEditor,
} as unknown as Record<Block['type'], ComponentType<EditorProps<never>>>;
