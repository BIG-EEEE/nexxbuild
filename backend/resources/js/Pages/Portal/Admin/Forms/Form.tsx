import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ChevronDown, ChevronUp, Copy, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { SlugField } from '@/components/ui/slug-field';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { AddFieldMenu } from '@/components/forms/editor/AddFieldMenu';
import { FieldSettings } from '@/components/forms/editor/FieldSettings';
import { FORM_FIELD_CATALOG_BY_TYPE, newFormField } from '@/lib/formFieldCatalog';
import { type AdminForm, type FormFieldDef, type FormFieldType, type FormStepDef } from '@/types/forms';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function FormBuilder({ form }: { form?: AdminForm }) {
    const isEdit = Boolean(form);

    const { data, setData, post, put, processing, errors } = useForm({
        name: form?.name ?? '',
        slug: form?.slug ?? '',
        description: form?.description ?? '',
        is_multistep: form?.is_multistep ?? false,
        status: form?.status ?? 'draft',
        success_message: form?.success_message ?? '',
        redirect_url: form?.redirect_url ?? '',
        notify_admin: form?.notify_admin ?? true,
        admin_recipient_emails: form?.admin_recipient_emails ?? '',
        send_confirmation: form?.send_confirmation ?? false,
        confirmation_subject: form?.confirmation_subject ?? '',
        confirmation_message: form?.confirmation_message ?? '',
        recaptcha_enabled: form?.recaptcha_enabled ?? false,
        steps: (form?.steps ?? []) as FormStepDef[],
        fields: (form?.fields.map((f) => ({
            ...f,
            step_index: f.form_step_id ? form.steps.findIndex((s) => s.id === f.form_step_id) : null,
        })) ?? []) as FormFieldDef[],
    });

    const [sidebarTab, setSidebarTab] = useState<'form' | 'field'>('form');
    const [selectedIndex, setSelectedIndex] = useState<number | null>(null);

    function submit(e: FormEvent) {
        e.preventDefault();
        if (isEdit && form) {
            put(`/portal/admin/forms/${form.slug}`);
        } else {
            post('/portal/admin/forms');
        }
    }

    function addStep() {
        setData('steps', [...data.steps, { title: `Step ${data.steps.length + 1}`, description: null }]);
    }

    function updateStep(i: number, patch: Partial<FormStepDef>) {
        setData(
            'steps',
            data.steps.map((s, idx) => (idx === i ? { ...s, ...patch } : s)),
        );
    }

    function removeStep(i: number) {
        setData(
            'steps',
            data.steps.filter((_, idx) => idx !== i),
        );
        setData(
            'fields',
            data.fields.map((f) => (f.step_index === i ? { ...f, step_index: null } : f)),
        );
    }

    function addField(type: FormFieldType) {
        const field = newFormField(type);
        setData('fields', [...data.fields, { ...field, step_index: data.is_multistep ? 0 : null }]);
        setSelectedIndex(data.fields.length);
        setSidebarTab('field');
    }

    function updateField(i: number, field: FormFieldDef) {
        setData(
            'fields',
            data.fields.map((f, idx) => (idx === i ? field : f)),
        );
    }

    function moveField(i: number, direction: 'up' | 'down') {
        const swap = direction === 'up' ? i - 1 : i + 1;
        if (swap < 0 || swap >= data.fields.length) return;
        const next = [...data.fields];
        [next[i], next[swap]] = [next[swap], next[i]];
        setData('fields', next);
        if (selectedIndex === i) setSelectedIndex(swap);
        else if (selectedIndex === swap) setSelectedIndex(i);
    }

    function duplicateField(i: number) {
        const clone = { ...data.fields[i], name: `${data.fields[i].name}_copy` };
        const next = [...data.fields];
        next.splice(i + 1, 0, clone);
        setData('fields', next);
    }

    function removeField(i: number) {
        setData(
            'fields',
            data.fields.filter((_, idx) => idx !== i),
        );
        if (selectedIndex === i) setSelectedIndex(null);
    }

    const selectedField = selectedIndex !== null ? data.fields[selectedIndex] : null;

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/forms"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Forms
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">
                    {isEdit ? `Edit ${form?.name}` : 'New form'}
                </h1>
                <div className="flex items-center gap-4">
                    {isEdit && form && (
                        <Link
                            href={`/portal/admin/forms/${form.slug}/submissions`}
                            className="text-sm text-muted hover:text-ink"
                        >
                            View submissions →
                        </Link>
                    )}
                    <Button type="submit" form="form-builder" disabled={processing}>
                        {isEdit ? 'Save changes' : 'Create form'}
                    </Button>
                </div>
            </div>

            <form
                id="form-builder"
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

                    <Field label="Description (optional)" htmlFor="description" error={errors.description}>
                        <Input
                            id="description"
                            className={inputClasses}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                        />
                    </Field>

                    <label className="flex items-center gap-2 text-sm text-ink">
                        <input
                            type="checkbox"
                            checked={data.is_multistep}
                            onChange={(e) => setData('is_multistep', e.target.checked)}
                        />
                        Multi-step form
                    </label>

                    {data.is_multistep && (
                        <div>
                            <p className="mb-2 text-sm font-medium text-ink">Steps</p>
                            <div className="flex flex-col gap-3">
                                {data.steps.map((step, i) => (
                                    <div
                                        key={i}
                                        className="flex gap-2 rounded-[12px] border border-divider p-3.5"
                                    >
                                        <div className="flex flex-1 flex-col gap-2">
                                            <Input
                                                className={inputClasses}
                                                value={step.title}
                                                onChange={(e) => updateStep(i, { title: e.target.value })}
                                                placeholder="Step title"
                                            />
                                            <Input
                                                className={inputClasses}
                                                value={step.description ?? ''}
                                                onChange={(e) =>
                                                    updateStep(i, { description: e.target.value || null })
                                                }
                                                placeholder="Step description (optional)"
                                            />
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => removeStep(i)}
                                            className="flex h-9 w-9 shrink-0 items-center justify-center self-start rounded-[10px] text-dim hover:bg-canvas hover:text-red-500"
                                            aria-label="Remove step"
                                        >
                                            <Trash2 size={14} />
                                        </button>
                                    </div>
                                ))}
                                <Button
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    onClick={addStep}
                                    className="self-start"
                                >
                                    Add step
                                </Button>
                            </div>
                        </div>
                    )}

                    <div className="flex items-center justify-between">
                        <p className="text-sm font-medium text-ink">Fields</p>
                        <AddFieldMenu onAdd={addField} />
                    </div>

                    {errors.fields && <p className="text-sm text-red-500">{errors.fields}</p>}

                    {data.fields.length === 0 && (
                        <p className="rounded-[12px] border border-dashed border-divider p-6 text-center text-sm text-muted">
                            No fields yet — add your first one above.
                        </p>
                    )}

                    <div className="flex flex-col gap-2">
                        {data.fields.map((field, i) => {
                            const entry = FORM_FIELD_CATALOG_BY_TYPE[field.type];
                            const selected = selectedIndex === i;
                            return (
                                <div
                                    key={i}
                                    className={`flex items-center gap-3 rounded-[12px] border p-3.5 transition-colors ${
                                        selected
                                            ? 'border-accent bg-accent/[0.03]'
                                            : 'border-divider hover:border-ink/20'
                                    }`}
                                >
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setSelectedIndex(i);
                                            setSidebarTab('field');
                                        }}
                                        className="flex flex-1 items-center gap-2.5 text-left"
                                    >
                                        <entry.icon size={15} className="shrink-0 text-accent" />
                                        <span className="min-w-0">
                                            <span className="block truncate text-sm font-medium text-ink">
                                                {field.label}
                                                {field.validation.required && (
                                                    <span className="text-red-500"> *</span>
                                                )}
                                            </span>
                                            <span className="block truncate text-xs text-dim">
                                                {entry.label}
                                                {data.is_multistep &&
                                                field.step_index !== null &&
                                                field.step_index !== undefined
                                                    ? ` · ${data.steps[field.step_index]?.title ?? ''}`
                                                    : ''}
                                            </span>
                                        </span>
                                    </button>
                                    {data.is_multistep && (
                                        <select
                                            className="rounded-[8px] border border-divider bg-canvas px-2 py-1 text-xs"
                                            value={field.step_index ?? ''}
                                            onChange={(e) =>
                                                updateField(i, {
                                                    ...field,
                                                    step_index: Number(e.target.value),
                                                })
                                            }
                                        >
                                            {data.steps.map((s, si) => (
                                                <option key={si} value={si}>
                                                    {s.title}
                                                </option>
                                            ))}
                                        </select>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => moveField(i, 'up')}
                                        disabled={i === 0}
                                        className="flex h-8 w-8 items-center justify-center rounded-[8px] text-dim hover:bg-canvas hover:text-ink disabled:opacity-30"
                                        aria-label="Move up"
                                    >
                                        <ChevronUp size={14} />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => moveField(i, 'down')}
                                        disabled={i === data.fields.length - 1}
                                        className="flex h-8 w-8 items-center justify-center rounded-[8px] text-dim hover:bg-canvas hover:text-ink disabled:opacity-30"
                                        aria-label="Move down"
                                    >
                                        <ChevronDown size={14} />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => duplicateField(i)}
                                        className="flex h-8 w-8 items-center justify-center rounded-[8px] text-dim hover:bg-canvas hover:text-ink"
                                        aria-label="Duplicate"
                                    >
                                        <Copy size={14} />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => removeField(i)}
                                        className="flex h-8 w-8 items-center justify-center rounded-[8px] text-dim hover:bg-canvas hover:text-red-500"
                                        aria-label="Delete"
                                    >
                                        <Trash2 size={14} />
                                    </button>
                                </div>
                            );
                        })}
                    </div>
                </div>

                <aside className="lg:sticky lg:top-6">
                    <Tabs value={sidebarTab} onValueChange={(v) => setSidebarTab(v as 'form' | 'field')}>
                        <TabsList>
                            <TabsTrigger value="form">Form</TabsTrigger>
                            <TabsTrigger value="field">Field</TabsTrigger>
                        </TabsList>

                        <TabsContent value="form" className="mt-6 flex flex-col gap-5">
                            <Field label="Status" htmlFor="status" error={errors.status}>
                                <select
                                    id="status"
                                    className={inputClasses}
                                    value={data.status}
                                    onChange={(e) => setData('status', e.target.value as 'draft' | 'active')}
                                >
                                    <option value="draft">Draft</option>
                                    <option value="active">Active</option>
                                </select>
                            </Field>
                            <Field label="Success message" htmlFor="success_message">
                                <Input
                                    id="success_message"
                                    className={inputClasses}
                                    value={data.success_message}
                                    onChange={(e) => setData('success_message', e.target.value)}
                                    placeholder="Thank you — your submission was received."
                                />
                            </Field>
                            <Field label="Redirect URL (optional)" htmlFor="redirect_url">
                                <Input
                                    id="redirect_url"
                                    className={inputClasses}
                                    value={data.redirect_url}
                                    onChange={(e) => setData('redirect_url', e.target.value)}
                                    placeholder="Leave blank to show the success message instead"
                                />
                            </Field>

                            <div className="border-t border-divider pt-5">
                                <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-dim">
                                    Notifications
                                </p>
                                <label className="flex items-center gap-2 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        checked={data.notify_admin}
                                        onChange={(e) => setData('notify_admin', e.target.checked)}
                                    />
                                    Notify staff by email
                                </label>
                                {data.notify_admin && (
                                    <Field label="Recipients (optional)" htmlFor="admin_recipient_emails">
                                        <Input
                                            id="admin_recipient_emails"
                                            className={inputClasses}
                                            value={data.admin_recipient_emails}
                                            onChange={(e) =>
                                                setData('admin_recipient_emails', e.target.value)
                                            }
                                            placeholder="Leave blank to notify Admins"
                                        />
                                    </Field>
                                )}
                                <label className="mt-3 flex items-center gap-2 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        checked={data.send_confirmation}
                                        onChange={(e) => setData('send_confirmation', e.target.checked)}
                                    />
                                    Email the submitter a confirmation
                                </label>
                                {data.send_confirmation && (
                                    <div className="mt-3 flex flex-col gap-3">
                                        <Input
                                            className={inputClasses}
                                            value={data.confirmation_subject}
                                            onChange={(e) => setData('confirmation_subject', e.target.value)}
                                            placeholder="Subject"
                                        />
                                        <textarea
                                            rows={3}
                                            className={`${inputClasses} resize-none`}
                                            value={data.confirmation_message}
                                            onChange={(e) => setData('confirmation_message', e.target.value)}
                                            placeholder="Message"
                                        />
                                        <p className="text-xs text-dim">
                                            Requires an Email field on this form.
                                        </p>
                                    </div>
                                )}
                            </div>

                            <div className="border-t border-divider pt-5">
                                <label className="flex items-center gap-2 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        checked={data.recaptcha_enabled}
                                        onChange={(e) => setData('recaptcha_enabled', e.target.checked)}
                                    />
                                    Require reCAPTCHA
                                </label>
                                <p className="mt-1 text-xs text-dim">
                                    Uses the site-wide reCAPTCHA configuration in Website Manager.
                                </p>
                            </div>
                        </TabsContent>

                        <TabsContent value="field" className="mt-6">
                            {!selectedField ? (
                                <p className="rounded-[12px] border border-dashed border-divider p-6 text-center text-sm text-muted">
                                    Select a field on the left to edit it here.
                                </p>
                            ) : (
                                <FieldSettings
                                    field={selectedField}
                                    otherFields={data.fields.filter((_, idx) => idx !== selectedIndex)}
                                    onChange={(field) => updateField(selectedIndex!, field)}
                                />
                            )}
                        </TabsContent>
                    </Tabs>
                </aside>
            </form>
        </PortalLayout>
    );
}
