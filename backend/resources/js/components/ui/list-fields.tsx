import { Plus, X } from 'lucide-react';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const removeClasses =
    'flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] text-dim hover:bg-canvas hover:text-red-500';

/**
 * A list of text lines the editor can add to and remove from (intro paragraphs, problems, outcomes).
 * `multiline` uses a textarea per item.
 */
export function StringList({
    label,
    hint,
    items,
    onChange,
    placeholder,
    addLabel = 'Add item',
    multiline = false,
    error,
}: {
    label: string;
    hint?: string;
    items: string[];
    onChange: (next: string[]) => void;
    placeholder?: string;
    addLabel?: string;
    multiline?: boolean;
    error?: string;
}) {
    return (
        <fieldset className="min-w-0">
            <legend className="mb-1 text-sm font-medium text-ink">{label}</legend>
            {hint && <p className="mb-2 text-xs text-dim">{hint}</p>}
            <div className="flex flex-col gap-2">
                {items.map((item, i) => (
                    <div key={i} className="flex gap-2">
                        {multiline ? (
                            <textarea
                                rows={3}
                                className={`${inputClasses} resize-y`}
                                value={item}
                                placeholder={placeholder}
                                aria-label={`${label} ${i + 1}`}
                                onChange={(e) => onChange(items.map((v, idx) => (idx === i ? e.target.value : v)))}
                            />
                        ) : (
                            <Input
                                className={inputClasses}
                                value={item}
                                placeholder={placeholder}
                                aria-label={`${label} ${i + 1}`}
                                onChange={(e) => onChange(items.map((v, idx) => (idx === i ? e.target.value : v)))}
                            />
                        )}
                        <button
                            type="button"
                            onClick={() => onChange(items.filter((_, idx) => idx !== i))}
                            className={removeClasses}
                            aria-label={`Remove ${label} ${i + 1}`}
                        >
                            <X size={15} />
                        </button>
                    </div>
                ))}
                <button
                    type="button"
                    onClick={() => onChange([...items, ''])}
                    className="mt-1 inline-flex w-fit items-center gap-1.5 text-sm text-accent hover:underline"
                >
                    <Plus size={14} />
                    {addLabel}
                </button>
            </div>
            {error && (
                <p role="alert" className="mt-1.5 text-xs text-red-500">
                    {error}
                </p>
            )}
        </fieldset>
    );
}

export type TitledText = { title: string; description: string };

/** A list of items that each have a title and a description (deliverables, process steps, work done). */
export function TitledTextList({
    label,
    hint,
    items,
    onChange,
    addLabel = 'Add item',
    titlePlaceholder = 'Title',
    descriptionPlaceholder = 'Description',
    error,
}: {
    label: string;
    hint?: string;
    items: TitledText[];
    onChange: (next: TitledText[]) => void;
    addLabel?: string;
    titlePlaceholder?: string;
    descriptionPlaceholder?: string;
    error?: string;
}) {
    const update = (i: number, patch: Partial<TitledText>) =>
        onChange(items.map((v, idx) => (idx === i ? { ...v, ...patch } : v)));

    return (
        <fieldset className="min-w-0">
            <legend className="mb-1 text-sm font-medium text-ink">{label}</legend>
            {hint && <p className="mb-2 text-xs text-dim">{hint}</p>}
            <div className="flex flex-col gap-3">
                {items.map((item, i) => (
                    <div key={i} className="flex gap-2 rounded-[14px] border border-divider p-3">
                        <div className="flex min-w-0 flex-1 flex-col gap-2">
                            <Input
                                className={inputClasses}
                                value={item.title}
                                placeholder={titlePlaceholder}
                                aria-label={`${label} ${i + 1} title`}
                                onChange={(e) => update(i, { title: e.target.value })}
                            />
                            <textarea
                                rows={2}
                                className={`${inputClasses} resize-y`}
                                value={item.description}
                                placeholder={descriptionPlaceholder}
                                aria-label={`${label} ${i + 1} description`}
                                onChange={(e) => update(i, { description: e.target.value })}
                            />
                        </div>
                        <button
                            type="button"
                            onClick={() => onChange(items.filter((_, idx) => idx !== i))}
                            className={removeClasses}
                            aria-label={`Remove ${label} ${i + 1}`}
                        >
                            <X size={15} />
                        </button>
                    </div>
                ))}
                <button
                    type="button"
                    onClick={() => onChange([...items, { title: '', description: '' }])}
                    className="inline-flex w-fit items-center gap-1.5 text-sm text-accent hover:underline"
                >
                    <Plus size={14} />
                    {addLabel}
                </button>
            </div>
            {error && (
                <p role="alert" className="mt-1.5 text-xs text-red-500">
                    {error}
                </p>
            )}
        </fieldset>
    );
}

export type Check = { level: 'blocker' | 'warning'; field: string; message: string };

/** The publish checks for a record: what blocks publishing and what is only a recommendation. */
export function PublishChecksPanel({ checks }: { checks: Check[] }) {
    if (checks.length === 0) {
        return (
            <p className="rounded-[14px] border border-divider px-4 py-3 text-sm text-muted">
                Publish checks: nothing to fix.
            </p>
        );
    }
    const blockers = checks.filter((c) => c.level === 'blocker');
    const warnings = checks.filter((c) => c.level === 'warning');

    return (
        <section aria-label="Publish checks" className="rounded-[14px] border border-divider px-4 py-3 text-sm">
            <p className="mb-2 font-medium text-ink">Publish checks</p>
            {blockers.length > 0 && (
                <>
                    <p className="text-xs font-semibold uppercase tracking-wider text-red-500">
                        Fix before publishing
                    </p>
                    <ul className="mb-2 mt-1 list-disc pl-5 text-muted">
                        {blockers.map((c) => (
                            <li key={`${c.field}-${c.message}`}>{c.message}</li>
                        ))}
                    </ul>
                </>
            )}
            {warnings.length > 0 && (
                <>
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">Recommended</p>
                    <ul className="mt-1 list-disc pl-5 text-muted">
                        {warnings.map((c) => (
                            <li key={`${c.field}-${c.message}`}>{c.message}</li>
                        ))}
                    </ul>
                </>
            )}
        </section>
    );
}
