import { router } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CheckCircle2, Eye, EyeOff, Loader2, Plus, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useRef, useState, type FormEvent, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { FormFileDropzone } from '@/components/forms/FormFileDropzone';
import { useRecaptcha } from '@/lib/useRecaptcha';
import {
    type ConditionalLogic,
    type FormFieldDef,
    type FormFieldOption,
    type HydratedForm,
    type RepeaterSubFieldDef,
} from '@/types/forms';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type ScalarValue = string | number | boolean | string[] | File | File[] | null | undefined;
type RepeaterRow = Record<string, ScalarValue>;
type Values = Record<string, ScalarValue | RepeaterRow[]>;

const DRAFT_TTL_MS = 1000 * 60 * 60 * 24 * 7; // a week — long enough to resume tomorrow, not forever

function draftKey(form: HydratedForm): string {
    return `kmd-form-draft-${form.slug}`;
}

/** Reads a saved draft synchronously (used as a lazy useState initializer,
 *  not an effect, so restoring on mount never triggers a second render). */
function loadDraft(form: HydratedForm): { values: Values; stepIndex: number } {
    try {
        const raw = localStorage.getItem(draftKey(form));
        if (!raw) return { values: {}, stepIndex: 0 };
        const saved = JSON.parse(raw) as { savedAt: number; stepIndex: number; values: Values };
        if (Date.now() - saved.savedAt > DRAFT_TTL_MS) {
            localStorage.removeItem(draftKey(form));
            return { values: {}, stepIndex: 0 };
        }
        return { values: saved.values ?? {}, stepIndex: saved.stepIndex ?? 0 };
    } catch {
        return { values: {}, stepIndex: 0 };
    }
}

function isVisible(field: FormFieldDef, values: Values): boolean {
    const logic = field.conditional_logic as ConditionalLogic | null;
    if (!logic) return true;

    const actual = values[logic.field];
    const expected = logic.value;

    switch (logic.operator) {
        case 'equals':
            return String(actual ?? '') === expected;
        case 'not_equals':
            return String(actual ?? '') !== expected;
        case 'contains':
            return typeof actual === 'string' && actual.includes(expected);
        case 'selected':
            return Array.isArray(actual)
                ? (actual as string[]).includes(expected)
                : String(actual ?? '') === expected;
        case 'greater_than':
            return typeof actual === 'number' && actual > Number(expected);
        case 'less_than':
            return typeof actual === 'number' && actual < Number(expected);
        default:
            return true;
    }
}

function isBlank(type: string, value: ScalarValue): boolean {
    if (type === 'file') return !value;
    if (type === 'multi_file') return !Array.isArray(value) || value.length === 0;
    return value === undefined || value === null || value === '' || value === false;
}

/** Renders one scalar control — shared by top-level fields and repeater
 *  sub-fields, so a "Text" input behaves identically in both places. */
function FieldInput({
    type,
    name,
    options,
    fileTypes,
    placeholder,
    value,
    onChange,
}: {
    type: FormFieldDef['type'] | RepeaterSubFieldDef['type'];
    name: string;
    options?: FormFieldOption[] | null;
    fileTypes?: string[] | null;
    placeholder?: string | null;
    value: ScalarValue;
    onChange: (value: ScalarValue) => void;
}) {
    const id = `field-${name}`;
    const accept = (fileTypes ?? []).map((t) => `.${t}`).join(',') || undefined;
    const [passwordVisible, setPasswordVisible] = useState(false);

    switch (type) {
        case 'password':
            return (
                <div className="relative">
                    <input
                        id={id}
                        type={passwordVisible ? 'text' : 'password'}
                        className={`${inputClasses} pr-10`}
                        placeholder={placeholder ?? undefined}
                        value={(value as string) ?? ''}
                        onChange={(e) => onChange(e.target.value)}
                    />
                    <button
                        type="button"
                        onClick={() => setPasswordVisible((v) => !v)}
                        className="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-dim hover:text-ink focus-visible:text-ink"
                        aria-label={passwordVisible ? 'Hide password' : 'Show password'}
                        aria-pressed={passwordVisible}
                    >
                        {passwordVisible ? <EyeOff className="size-4" aria-hidden="true" /> : <Eye className="size-4" aria-hidden="true" />}
                    </button>
                </div>
            );
        case 'textarea':
            return (
                <textarea
                    id={id}
                    rows={4}
                    className={`${inputClasses} resize-none`}
                    placeholder={placeholder ?? undefined}
                    value={(value as string) ?? ''}
                    onChange={(e) => onChange(e.target.value)}
                />
            );
        case 'select':
            return (
                <select id={id} className={inputClasses} value={(value as string) ?? ''} onChange={(e) => onChange(e.target.value)}>
                    <option value="">Select…</option>
                    {(options ?? []).map((opt) => (
                        <option key={opt.value} value={opt.value}>
                            {opt.label}
                        </option>
                    ))}
                </select>
            );
        case 'multiselect':
            return (
                <select
                    id={id}
                    multiple
                    className={`${inputClasses} h-auto min-h-[7rem]`}
                    value={(value as string[]) ?? []}
                    onChange={(e) => onChange(Array.from(e.target.selectedOptions).map((o) => o.value))}
                >
                    {(options ?? []).map((opt) => (
                        <option key={opt.value} value={opt.value}>
                            {opt.label}
                        </option>
                    ))}
                </select>
            );
        case 'radio':
            return (
                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    {(options ?? []).map((opt) => (
                        <label key={opt.value} className="flex items-center gap-2.5 text-sm text-ink">
                            <input type="radio" name={id} checked={value === opt.value} onChange={() => onChange(opt.value)} />
                            {opt.label}
                        </label>
                    ))}
                </div>
            );
        case 'checkbox_group': {
            const selected = (value as string[]) ?? [];
            return (
                <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    {(options ?? []).map((opt) => (
                        <label key={opt.value} className="flex items-center gap-2.5 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={selected.includes(opt.value)}
                                onChange={() =>
                                    onChange(
                                        selected.includes(opt.value)
                                            ? selected.filter((v) => v !== opt.value)
                                            : [...selected, opt.value],
                                    )
                                }
                            />
                            {opt.label}
                        </label>
                    ))}
                </div>
            );
        }
        case 'checkbox':
        case 'consent':
            return (
                <label className="flex items-start gap-2.5 text-sm text-ink">
                    <input type="checkbox" className="mt-0.5" checked={Boolean(value)} onChange={(e) => onChange(e.target.checked)} />
                </label>
            );
        case 'file':
            return (
                <FormFileDropzone
                    files={value instanceof File ? [value] : []}
                    onChange={(files) => onChange(files[0] ?? null)}
                    multiple={false}
                    accept={accept}
                />
            );
        case 'multi_file':
            return (
                <FormFileDropzone
                    files={Array.isArray(value) ? (value.filter((v) => v instanceof File) as File[]) : []}
                    onChange={(files) => onChange(files)}
                    multiple
                    accept={accept}
                />
            );
        case 'rating':
            return (
                <div className="flex gap-1.5">
                    {[1, 2, 3, 4, 5].map((n) => (
                        <button
                            key={n}
                            type="button"
                            onClick={() => onChange(n)}
                            className={`flex h-9 w-9 items-center justify-center rounded-full border text-sm font-medium transition-colors ${
                                Number(value) >= n ? 'border-accent bg-accent text-accent-ink' : 'border-divider text-dim hover:text-ink'
                            }`}
                        >
                            {n}
                        </button>
                    ))}
                </div>
            );
        case 'hidden':
            return null;
        default:
            return (
                <input
                    id={id}
                    type={type === 'phone' ? 'tel' : type}
                    className={inputClasses}
                    placeholder={placeholder ?? undefined}
                    value={(value as string) ?? ''}
                    onChange={(e) => onChange(e.target.value)}
                />
            );
    }
}

/** One field's full label + control + help/error chrome — pulled out so
 *  it renders identically whether it's a top-level field or (via
 *  RepeaterField) one column of a repeater row. */
function FieldWrapper({
    label,
    required,
    helpText,
    error,
    half,
    children,
}: {
    label: string;
    required?: boolean;
    helpText?: string | null;
    error?: string;
    half?: boolean;
    children: ReactNode;
}) {
    return (
        <div className={half ? '' : 'sm:col-span-2'}>
            <label className="mb-1.5 block text-sm font-medium text-ink">
                {label}
                {required && <span className="text-red-500"> *</span>}
            </label>
            {children}
            {helpText && <p className="mt-1 text-xs text-dim">{helpText}</p>}
            {error && <p className="mt-1 text-xs text-red-500">{error}</p>}
        </div>
    );
}

/** A repeatable group of rows (Services, Team Members, Portfolio
 *  Projects, …) — each row is its own card with its own sub-fields, so
 *  a long list never bleeds into a single confusing flat grid, and each
 *  row's files stay visibly grouped with that row only. Single column
 *  on mobile by construction (rows stack vertically regardless of
 *  viewport; only the sub-field grid inside a row responds at `sm:`). */
function RepeaterField({
    field,
    rows,
    errors,
    onChange,
}: {
    field: FormFieldDef;
    rows: RepeaterRow[];
    errors: Record<string, string>;
    onChange: (updater: (rows: RepeaterRow[]) => RepeaterRow[]) => void;
}) {
    const subFields = (field.options as RepeaterSubFieldDef[] | null) ?? [];

    // Every mutation goes through the functional-updater form (derives the
    // next array from whatever `rows` is at apply-time, not at click-time)
    // — rapid clicks (e.g. adding several rows back-to-back) each read the
    // latest state instead of racing on a stale closure and silently
    // dropping rows.
    function updateRow(index: number, name: string, value: ScalarValue) {
        onChange((prev) => prev.map((row, i) => (i === index ? { ...row, [name]: value } : row)));
    }

    function addRow() {
        onChange((prev) => [...prev, {}]);
    }

    function removeRow(index: number) {
        onChange((prev) => prev.filter((_, i) => i !== index));
    }

    return (
        <div className="flex flex-col gap-4">
            {rows.map((row, i) => (
                <div key={i} className="min-w-0 rounded-[14px] border border-divider p-4">
                    <div className="mb-3 flex items-center justify-between gap-2">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            {field.label} {i + 1}
                        </p>
                        <button
                            type="button"
                            onClick={() => removeRow(i)}
                            aria-label={`Remove ${field.label} ${i + 1}`}
                            className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                        >
                            <Trash2 size={14} />
                        </button>
                    </div>
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        {subFields.map((sub) => (
                            <FieldWrapper
                                key={sub.name}
                                label={sub.label}
                                required={sub.required}
                                error={errors[`${field.name}.${i}.${sub.name}`]}
                                half={sub.type !== 'file' && sub.type !== 'multi_file' && sub.type !== 'textarea'}
                            >
                                <FieldInput
                                    type={sub.type}
                                    name={`${field.name}-${i}-${sub.name}`}
                                    value={row[sub.name]}
                                    onChange={(v) => updateRow(i, sub.name, v)}
                                />
                            </FieldWrapper>
                        ))}
                    </div>
                </div>
            ))}
            {errors[field.name] && <p className="text-xs text-red-500">{errors[field.name]}</p>}
            <Button type="button" variant="secondary" size="sm" onClick={addRow} className="self-start">
                <Plus size={14} />
                Add {field.label}
            </Button>
        </div>
    );
}

function fieldSummaryValue(field: FormFieldDef, value: unknown): string {
    if (field.type === 'file' && value instanceof File) return value.name;
    if (field.type === 'multi_file' && Array.isArray(value)) {
        return value.length ? `${value.length} file${value.length === 1 ? '' : 's'} selected` : '—';
    }
    if (Array.isArray(value)) return value.length ? value.join(', ') : '—';
    if (typeof value === 'boolean') return value ? 'Yes' : 'No';
    if (value === undefined || value === null || value === '') return '—';
    return String(value);
}

/** The engine-generated final step — never admin-authored — listing
 *  everything answered, grouped by real step, each with a jump-back
 *  link, plus the accuracy-confirmation gate before Submit. */
function ReviewStep({
    form,
    values,
    confirmed,
    onConfirm,
    onEditStep,
}: {
    form: HydratedForm;
    values: Values;
    confirmed: boolean;
    onConfirm: (v: boolean) => void;
    onEditStep: (stepIndex: number) => void;
}) {
    return (
        <div className="flex flex-col gap-6">
            <div>
                <h3 className="font-display text-lg font-semibold text-ink">Review your answers</h3>
                <p className="mt-1 text-sm text-muted">Check everything below, then confirm and submit.</p>
            </div>

            {form.steps.map((step, stepIndex) => {
                const stepFields = form.fields.filter((f) => f.form_step_id === step.id && f.type !== 'hidden' && isVisible(f, values));
                if (stepFields.length === 0) return null;

                return (
                    <div key={step.id} className="min-w-0 rounded-[14px] border border-divider p-4">
                        <div className="mb-3 flex items-center justify-between gap-2">
                            <p className="text-sm font-semibold text-ink">{step.title}</p>
                            <button
                                type="button"
                                onClick={() => onEditStep(stepIndex)}
                                className="shrink-0 text-xs font-medium text-accent hover:underline"
                            >
                                Edit
                            </button>
                        </div>
                        <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            {stepFields.map((f) => (
                                <div key={f.name} className="min-w-0">
                                    <dt className="text-xs text-dim">{f.label}</dt>
                                    <dd className="mt-0.5 truncate text-sm text-ink">
                                        {f.type === 'repeater'
                                            ? `${(values[f.name] as RepeaterRow[] | undefined)?.length ?? 0} entr${
                                                  ((values[f.name] as RepeaterRow[] | undefined)?.length ?? 0) === 1 ? 'y' : 'ies'
                                              }`
                                            : fieldSummaryValue(f, values[f.name])}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                );
            })}

            <label className="flex items-start gap-2.5 rounded-[12px] border border-divider p-3.5 text-sm text-ink">
                <input type="checkbox" className="mt-0.5" checked={confirmed} onChange={(e) => onConfirm(e.target.checked)} />
                I confirm the information provided is accurate to the best of my knowledge.
            </label>
        </div>
    );
}

export function PublicForm({ form }: { form: HydratedForm }) {
    // Draft autosave (client-side only — no server-side draft state exists
    // in this app; a lost tab shouldn't cost a long submission). Files
    // can't survive localStorage, so only scalar answers are restored —
    // the client re-attaches any files after coming back. Restored via a
    // lazy initializer (runs once, synchronously, before first paint)
    // rather than a mount effect, so there's no extra render pass.
    const [values, setValues] = useState<Values>(() => loadDraft(form).values);
    const [stepIndex, setStepIndex] = useState(() => loadDraft(form).stepIndex);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [submitting, setSubmitting] = useState(false);
    const [success, setSuccess] = useState(false);
    const [submissionId, setSubmissionId] = useState<number | null>(null);
    const [confirmed, setConfirmed] = useState(false);
    const recaptchaContainer = useRef<HTMLDivElement>(null);
    const { getToken } = useRecaptcha(form.recaptcha, recaptchaContainer, 'form_submit');

    useEffect(() => {
        try {
            const serializable = Object.fromEntries(
                Object.entries(values).filter(([, v]) => !(v instanceof File) && !(Array.isArray(v) && v.some((x) => x instanceof File))),
            );
            localStorage.setItem(draftKey(form), JSON.stringify({ savedAt: Date.now(), stepIndex, values: serializable }));
        } catch {
            // Privacy mode / storage full — autosave is a convenience, never required.
        }
    }, [values, stepIndex, form]);

    const realSteps = form.is_multistep ? form.steps : [{ id: 0, title: '', description: null }];
    const steps = [...realSteps, { id: -1, title: 'Review', description: null }];
    const isReviewStep = stepIndex === steps.length - 1;

    const fieldsByStep = useMemo(() => {
        if (!form.is_multistep) return [form.fields];
        return form.steps.map((step) => form.fields.filter((f) => f.form_step_id === step.id));
    }, [form]);

    const currentFields = isReviewStep ? [] : (fieldsByStep[stepIndex] ?? []).filter((f) => isVisible(f, values));

    function setValue(name: string, value: Values[string]) {
        setValues((prev) => ({ ...prev, [name]: value }));
        setErrors((prev) => (prev[name] ? { ...prev, [name]: '' } : prev));
    }

    function updateRepeater(name: string, updater: (rows: RepeaterRow[]) => RepeaterRow[]) {
        setValues((prev) => ({ ...prev, [name]: updater((prev[name] as RepeaterRow[] | undefined) ?? []) }));
    }

    function validateCurrentStep(): boolean {
        const nextErrors: Record<string, string> = {};

        for (const field of currentFields) {
            if (field.type === 'repeater') {
                const rows = (values[field.name] as RepeaterRow[] | undefined) ?? [];
                if (field.validation.required && rows.length === 0) {
                    nextErrors[field.name] = `Add at least one ${field.label} entry.`;
                }
                const subFields = (field.options as RepeaterSubFieldDef[] | null) ?? [];
                rows.forEach((row, i) => {
                    subFields.forEach((sub) => {
                        if (sub.required && isBlank(sub.type, row[sub.name])) {
                            nextErrors[`${field.name}.${i}.${sub.name}`] = `${sub.label} is required.`;
                        }
                    });
                });
                continue;
            }

            if (!field.validation.required) continue;
            if (isBlank(field.type, values[field.name] as ScalarValue)) {
                nextErrors[field.name] = `${field.label} is required.`;
            }
        }

        setErrors(nextErrors);
        return Object.keys(nextErrors).length === 0;
    }

    function next() {
        if (validateCurrentStep()) setStepIndex((i) => Math.min(i + 1, steps.length - 1));
    }

    function back() {
        setStepIndex((i) => Math.max(0, i - 1));
    }

    function appendValue(payload: FormData, key: string, value: ScalarValue) {
        if (value === undefined || value === null) return;
        if (Array.isArray(value)) {
            value.forEach((v) => payload.append(`${key}[]`, v instanceof File ? v : String(v)));
        } else if (value instanceof File) {
            payload.append(key, value);
        } else {
            payload.append(key, String(value));
        }
    }

    async function submit(e: FormEvent) {
        e.preventDefault();
        if (!confirmed) return;

        setSubmitting(true);
        const token = await getToken();

        const hasFiles = form.fields.some(
            (f) =>
                f.type === 'file' ||
                f.type === 'multi_file' ||
                (f.type === 'repeater' &&
                    ((f.options as RepeaterSubFieldDef[] | null) ?? []).some((s) => s.type === 'file' || s.type === 'multi_file')),
        );
        const payload = new FormData();

        for (const field of form.fields) {
            const value = values[field.name];
            if (value === undefined) continue;

            if (field.type === 'repeater') {
                (value as RepeaterRow[]).forEach((row, i) => {
                    Object.entries(row).forEach(([subName, subValue]) => {
                        appendValue(payload, `${field.name}[${i}][${subName}]`, subValue);
                    });
                });
                continue;
            }

            appendValue(payload, field.name, value as ScalarValue);
        }

        payload.append('recaptcha_token', token);

        router.post(`/forms/${form.slug}/submit`, payload, {
            forceFormData: hasFiles,
            preserveScroll: true,
            onSuccess: (page) => {
                setSuccess(true);
                const flash = page.props?.flash as { submissionId?: number } | undefined;
                setSubmissionId(flash?.submissionId ?? null);
                try {
                    localStorage.removeItem(draftKey(form));
                } catch {
                    // Nothing to clean up if storage was already unavailable.
                }
            },
            onError: (errs) => setErrors(errs as Record<string, string>),
            onFinish: () => setSubmitting(false),
        });
    }

    if (success) {
        return (
            <div className="not-prose flex flex-col items-center gap-3 rounded-[16px] border border-divider bg-canvas p-10 text-center">
                <CheckCircle2 size={28} className="text-emerald-500" />
                <p className="font-medium text-ink">{form.success_message ?? 'Thank you — your submission was received.'}</p>
                {submissionId && <p className="text-xs text-dim">Reference #{submissionId}</p>}
            </div>
        );
    }

    return (
        <form onSubmit={submit} className="not-prose flex flex-col gap-6">
            {steps.length > 1 && (
                <div className="flex items-center gap-2 overflow-x-auto">
                    {steps.map((step, i) => (
                        <div key={step.id} className="flex min-w-[3.5rem] flex-1 flex-col gap-1.5">
                            <div className={`h-1 rounded-full transition-colors ${i <= stepIndex ? 'bg-accent' : 'bg-divider'}`} />
                            <p className="truncate text-[11px] text-dim">{step.title}</p>
                        </div>
                    ))}
                </div>
            )}

            {isReviewStep ? (
                <ReviewStep form={form} values={values} confirmed={confirmed} onConfirm={setConfirmed} onEditStep={setStepIndex} />
            ) : (
                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    {currentFields.map((field) => {
                        if (field.type === 'repeater') {
                            return (
                                <div key={field.name} className="min-w-0 sm:col-span-2">
                                    <p className="mb-1.5 block text-sm font-medium text-ink">
                                        {field.label}
                                        {field.validation.required && <span className="text-red-500"> *</span>}
                                    </p>
                                    {field.help_text && <p className="mb-2 text-xs text-dim">{field.help_text}</p>}
                                    <RepeaterField
                                        field={field}
                                        rows={(values[field.name] as RepeaterRow[] | undefined) ?? []}
                                        errors={errors}
                                        onChange={(updater) => updateRepeater(field.name, updater)}
                                    />
                                </div>
                            );
                        }

                        return (
                            <div key={field.name} className={`min-w-0 ${field.width === 'half' ? '' : 'sm:col-span-2'}`}>
                                {field.type !== 'checkbox' && field.type !== 'consent' && (
                                    <label htmlFor={`field-${field.name}`} className="mb-1.5 block text-sm font-medium text-ink">
                                        {field.label}
                                        {field.validation.required && <span className="text-red-500"> *</span>}
                                    </label>
                                )}
                                <FieldInput
                                    type={field.type}
                                    name={field.name}
                                    options={field.options as FormFieldOption[] | null}
                                    fileTypes={field.validation.file_types}
                                    placeholder={field.placeholder}
                                    value={values[field.name] as ScalarValue}
                                    onChange={(v) => setValue(field.name, v)}
                                />
                                {(field.type === 'checkbox' || field.type === 'consent') && field.help_text && (
                                    <p className="mt-1 text-sm text-ink">{field.help_text}</p>
                                )}
                                {field.help_text && field.type !== 'checkbox' && field.type !== 'consent' && (
                                    <p className="mt-1 text-xs text-dim">{field.help_text}</p>
                                )}
                                {errors[field.name] && <p className="mt-1 text-xs text-red-500">{errors[field.name]}</p>}
                            </div>
                        );
                    })}
                </div>
            )}

            {/* Honeypot — never shown to a real visitor, filled only by bots. */}
            <div className="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
                <input type="text" name="_hp" tabIndex={-1} autoComplete="off" onChange={(e) => setValue('_hp', e.target.value)} />
            </div>

            {isReviewStep && form.recaptcha.enabled && form.recaptcha.mode === 'v2' && <div ref={recaptchaContainer} />}

            <div className="flex items-center justify-between gap-3">
                {stepIndex > 0 ? (
                    <Button type="button" variant="secondary" onClick={back}>
                        <ArrowLeft size={15} />
                        Back
                    </Button>
                ) : (
                    <span />
                )}
                {!isReviewStep ? (
                    <Button type="button" onClick={next}>
                        Next
                        <ArrowRight size={15} />
                    </Button>
                ) : (
                    <Button type="submit" disabled={submitting || !confirmed}>
                        {submitting && <Loader2 size={15} className="animate-spin" />}
                        Submit
                    </Button>
                )}
            </div>
        </form>
    );
}
