import { useEffect, useState } from 'react';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { slugify } from '@/lib/slugify';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent disabled:opacity-60';

/**
 * Slugs are never manually typed for a new record — this follows `source`
 * (name/title) automatically as the admin types, read-only, with a
 * "Customize" escape hatch for the rare case a specific URL is needed.
 *
 * For an EXISTING record (non-empty `value` on mount) it starts as a
 * normal editable field instead, decoupled from `source` — re-deriving a
 * live slug from every title edit would silently change the record's real
 * URL out from under existing links/bookmarks/SEO, which is worse than
 * asking for one manual edit on the rare rename that needs it.
 */
export function SlugField({
    source,
    value,
    onChange,
    error,
    label = 'Slug',
    htmlFor = 'slug',
}: {
    source: string;
    value: string;
    onChange: (slug: string) => void;
    error?: string;
    label?: string;
    htmlFor?: string;
}) {
    const [auto, setAuto] = useState(value === '');

    useEffect(() => {
        if (!auto) return;
        onChange(slugify(source));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [source, auto]);

    return (
        <Field label={label} htmlFor={htmlFor} error={error}>
            <div className="flex items-center gap-2">
                <Input
                    id={htmlFor}
                    className={inputClasses}
                    value={value}
                    readOnly={auto}
                    disabled={auto}
                    onChange={(e) => onChange(slugify(e.target.value))}
                />
                {auto && (
                    <button
                        type="button"
                        onClick={() => setAuto(false)}
                        className="shrink-0 text-xs font-medium text-accent hover:underline"
                    >
                        Customize
                    </button>
                )}
            </div>
            {auto && (
                <p className="mt-1.5 text-xs text-dim">
                    Generated automatically — click Customize to set your own.
                </p>
            )}
        </Field>
    );
}
