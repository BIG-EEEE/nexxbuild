import { Plus, Trash2 } from 'lucide-react';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { FORM_FIELD_CATALOG_BY_TYPE } from '@/lib/formFieldCatalog';
import {
    type ConditionalOperator,
    type FormFieldDef,
    type FormFieldOption,
    type RepeaterSubFieldDef,
    type RepeaterSubFieldType,
} from '@/types/forms';

const REPEATER_SUB_TYPES: { value: RepeaterSubFieldType; label: string }[] = [
    { value: 'text', label: 'Text' },
    { value: 'email', label: 'Email' },
    { value: 'phone', label: 'Phone' },
    { value: 'number', label: 'Number' },
    { value: 'textarea', label: 'Textarea' },
    { value: 'select', label: 'Select' },
    { value: 'date', label: 'Date' },
    { value: 'url', label: 'URL' },
    { value: 'file', label: 'File upload' },
    { value: 'multi_file', label: 'Multiple files' },
];

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const OPERATORS: { value: ConditionalOperator; label: string }[] = [
    { value: 'equals', label: 'equals' },
    { value: 'not_equals', label: 'does not equal' },
    { value: 'contains', label: 'contains' },
    { value: 'selected', label: 'is selected' },
    { value: 'greater_than', label: 'is greater than' },
    { value: 'less_than', label: 'is less than' },
];

const FILE_TYPE_OPTIONS = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp'];

export function FieldSettings({
    field,
    otherFields,
    onChange,
}: {
    field: FormFieldDef;
    otherFields: FormFieldDef[];
    onChange: (field: FormFieldDef) => void;
}) {
    const catalogEntry = FORM_FIELD_CATALOG_BY_TYPE[field.type];
    const isChoice = catalogEntry.needsOptions;
    const isFile = field.type === 'file' || field.type === 'multi_file';
    const isRepeater = field.type === 'repeater';
    const subFields = (isRepeater ? (field.options as RepeaterSubFieldDef[] | null) : null) ?? [];
    const choiceOptions = (isChoice ? (field.options as FormFieldOption[] | null) : null) ?? [];

    function setOptions(options: { label: string; value: string }[]) {
        onChange({ ...field, options });
    }

    function setSubFields(next: RepeaterSubFieldDef[]) {
        onChange({ ...field, options: next });
    }

    function subFieldKey(label: string, index: number, existing: RepeaterSubFieldDef[]): string {
        const base = label.trim().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '') || 'field';
        const taken = new Set(existing.filter((_, i) => i !== index).map((s) => s.name));
        let key = base;
        let n = 2;
        while (taken.has(key)) {
            key = `${base}_${n}`;
            n++;
        }
        return key;
    }

    return (
        <div className="flex flex-col gap-5">
            <Field label="Label" htmlFor="field-label">
                <Input
                    id="field-label"
                    className={inputClasses}
                    value={field.label}
                    onChange={(e) => onChange({ ...field, label: e.target.value })}
                />
            </Field>
            <Field label="Field key" htmlFor="field-name">
                <Input
                    id="field-name"
                    className={inputClasses}
                    value={field.name}
                    onChange={(e) =>
                        onChange({ ...field, name: e.target.value.replace(/[^a-zA-Z0-9_-]/g, '') })
                    }
                />
                <p className="text-xs text-dim">Letters, numbers, dashes, underscores. Must be unique.</p>
            </Field>
            {field.type !== 'hidden' && field.type !== 'consent' && (
                <Field label="Placeholder (optional)" htmlFor="field-placeholder">
                    <Input
                        id="field-placeholder"
                        className={inputClasses}
                        value={field.placeholder ?? ''}
                        onChange={(e) => onChange({ ...field, placeholder: e.target.value || null })}
                    />
                </Field>
            )}
            <Field label="Help text (optional)" htmlFor="field-help">
                <Input
                    id="field-help"
                    className={inputClasses}
                    value={field.help_text ?? ''}
                    onChange={(e) => onChange({ ...field, help_text: e.target.value || null })}
                    placeholder={
                        field.type === 'consent' ? 'The agreement text shown next to the checkbox' : undefined
                    }
                />
            </Field>

            {isChoice && (
                <div>
                    <p className="mb-2 text-sm font-medium text-ink">Options</p>
                    <div className="flex flex-col gap-2">
                        {choiceOptions.map((opt, i) => (
                            <div key={i} className="flex gap-2">
                                <Input
                                    className={inputClasses}
                                    value={opt.label}
                                    onChange={(e) => {
                                        const next = [...choiceOptions];
                                        next[i] = { label: e.target.value, value: e.target.value };
                                        setOptions(next);
                                    }}
                                    placeholder="Option label"
                                />
                                <button
                                    type="button"
                                    onClick={() => setOptions(choiceOptions.filter((_, idx) => idx !== i))}
                                    className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] text-dim hover:bg-canvas hover:text-red-500"
                                    aria-label="Remove option"
                                >
                                    <Trash2 size={14} />
                                </button>
                            </div>
                        ))}
                        <Button
                            type="button"
                            variant="secondary"
                            size="sm"
                            onClick={() =>
                                setOptions([
                                    ...choiceOptions,
                                    { label: '', value: `option-${choiceOptions.length + 1}` },
                                ])
                            }
                            className="self-start"
                        >
                            <Plus size={14} />
                            Add option
                        </Button>
                    </div>
                </div>
            )}

            {isRepeater && (
                <div>
                    <p className="mb-2 text-sm font-medium text-ink">Fields in each entry</p>
                    <p className="mb-3 text-xs text-dim">
                        The client sees these fields once per entry, with Add/Remove controls — e.g. one
                        "Name" and "Photo" field, repeated for as many Services or Team Members as they add.
                    </p>
                    <div className="flex flex-col gap-3">
                        {subFields.map((sub, i) => (
                            <div key={i} className="flex flex-col gap-2 rounded-[12px] border border-divider p-3">
                                <div className="flex gap-2">
                                    <Input
                                        className={inputClasses}
                                        value={sub.label}
                                        placeholder="Field label"
                                        onChange={(e) => {
                                            const next = [...subFields];
                                            next[i] = {
                                                ...sub,
                                                label: e.target.value,
                                                name: subFieldKey(e.target.value, i, subFields),
                                            };
                                            setSubFields(next);
                                        }}
                                    />
                                    <select
                                        className={inputClasses}
                                        value={sub.type}
                                        onChange={(e) => {
                                            const next = [...subFields];
                                            next[i] = { ...sub, type: e.target.value as RepeaterSubFieldType };
                                            setSubFields(next);
                                        }}
                                    >
                                        {REPEATER_SUB_TYPES.map((t) => (
                                            <option key={t.value} value={t.value}>
                                                {t.label}
                                            </option>
                                        ))}
                                    </select>
                                    <button
                                        type="button"
                                        onClick={() => setSubFields(subFields.filter((_, idx) => idx !== i))}
                                        className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] text-dim hover:bg-canvas hover:text-red-500"
                                        aria-label="Remove field"
                                    >
                                        <Trash2 size={14} />
                                    </button>
                                </div>
                                <label className="flex items-center gap-2 text-xs text-ink">
                                    <input
                                        type="checkbox"
                                        checked={sub.required}
                                        onChange={(e) => {
                                            const next = [...subFields];
                                            next[i] = { ...sub, required: e.target.checked };
                                            setSubFields(next);
                                        }}
                                    />
                                    Required
                                </label>
                            </div>
                        ))}
                        <Button
                            type="button"
                            variant="secondary"
                            size="sm"
                            onClick={() =>
                                setSubFields([
                                    ...subFields,
                                    {
                                        name: `field_${subFields.length + 1}`,
                                        label: '',
                                        type: 'text',
                                        required: false,
                                    },
                                ])
                            }
                            className="self-start"
                        >
                            <Plus size={14} />
                            Add field
                        </Button>
                    </div>
                </div>
            )}

            {isFile && (
                <div>
                    <p className="mb-2 text-sm font-medium text-ink">Allowed file types</p>
                    <div className="flex flex-wrap gap-2">
                        {FILE_TYPE_OPTIONS.map((ext) => {
                            const active = (field.validation.file_types ?? []).includes(ext);
                            return (
                                <button
                                    key={ext}
                                    type="button"
                                    onClick={() =>
                                        onChange({
                                            ...field,
                                            validation: {
                                                ...field.validation,
                                                file_types: active
                                                    ? (field.validation.file_types ?? []).filter(
                                                          (t) => t !== ext,
                                                      )
                                                    : [...(field.validation.file_types ?? []), ext],
                                            },
                                        })
                                    }
                                    className={`rounded-full border px-3 py-1.5 text-xs uppercase transition-colors ${
                                        active
                                            ? 'border-accent bg-accent/10 text-accent'
                                            : 'border-divider text-dim hover:text-ink'
                                    }`}
                                >
                                    {ext}
                                </button>
                            );
                        })}
                    </div>
                </div>
            )}

            {!isFile && field.type !== 'hidden' && (
                <div className="grid grid-cols-2 gap-3">
                    <Field label={isRepeater ? 'Min entries' : 'Min length/value'} htmlFor="field-min">
                        <Input
                            id="field-min"
                            type="number"
                            className={inputClasses}
                            value={field.validation.min ?? ''}
                            onChange={(e) =>
                                onChange({
                                    ...field,
                                    validation: {
                                        ...field.validation,
                                        min: e.target.value ? Number(e.target.value) : null,
                                    },
                                })
                            }
                        />
                    </Field>
                    <Field label={isRepeater ? 'Max entries' : 'Max length/value'} htmlFor="field-max">
                        <Input
                            id="field-max"
                            type="number"
                            className={inputClasses}
                            value={field.validation.max ?? ''}
                            onChange={(e) =>
                                onChange({
                                    ...field,
                                    validation: {
                                        ...field.validation,
                                        max: e.target.value ? Number(e.target.value) : null,
                                    },
                                })
                            }
                        />
                    </Field>
                </div>
            )}

            <label className="flex items-center gap-2 text-sm text-ink">
                <input
                    type="checkbox"
                    checked={field.validation.required}
                    onChange={(e) =>
                        onChange({
                            ...field,
                            validation: { ...field.validation, required: e.target.checked },
                        })
                    }
                />
                Required
            </label>

            <Field label="Width" htmlFor="field-width">
                <select
                    id="field-width"
                    className={inputClasses}
                    value={field.width}
                    onChange={(e) => onChange({ ...field, width: e.target.value as 'full' | 'half' })}
                >
                    <option value="full">Full width</option>
                    <option value="half">Half width</option>
                </select>
            </Field>

            <div className="border-t border-divider pt-5">
                <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-dim">
                    Show this field only if…
                </p>
                {otherFields.length === 0 ? (
                    <p className="text-sm text-muted">No other fields yet to condition on.</p>
                ) : (
                    <div className="flex flex-col gap-2.5">
                        <select
                            className={inputClasses}
                            value={field.conditional_logic?.field ?? ''}
                            onChange={(e) =>
                                onChange({
                                    ...field,
                                    conditional_logic: e.target.value
                                        ? { field: e.target.value, operator: 'equals', value: '' }
                                        : null,
                                })
                            }
                        >
                            <option value="">Always show</option>
                            {otherFields.map((f) => (
                                <option key={f.name} value={f.name}>
                                    {f.label}
                                </option>
                            ))}
                        </select>
                        {field.conditional_logic && (
                            <>
                                <select
                                    className={inputClasses}
                                    value={field.conditional_logic.operator}
                                    onChange={(e) =>
                                        onChange({
                                            ...field,
                                            conditional_logic: {
                                                ...field.conditional_logic!,
                                                operator: e.target.value as ConditionalOperator,
                                            },
                                        })
                                    }
                                >
                                    {OPERATORS.map((op) => (
                                        <option key={op.value} value={op.value}>
                                            {op.label}
                                        </option>
                                    ))}
                                </select>
                                <Input
                                    className={inputClasses}
                                    value={field.conditional_logic.value}
                                    onChange={(e) =>
                                        onChange({
                                            ...field,
                                            conditional_logic: {
                                                ...field.conditional_logic!,
                                                value: e.target.value,
                                            },
                                        })
                                    }
                                    placeholder="Value"
                                />
                            </>
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}
