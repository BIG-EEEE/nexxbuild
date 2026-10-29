import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2 } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type Template = {
    key: string;
    subject: string | null;
    intro: string | null;
    button_label: string | null;
    footer: string | null;
    is_active: boolean;
    customized: boolean;
    tokens: string[];
};

const TEMPLATE_LABELS: Record<string, string> = {
    order_confirmation: 'Order confirmation',
};

const DEFAULTS: Record<string, { subject: string; intro: string; button_label: string; footer: string }> = {
    order_confirmation: {
        subject: 'Order confirmed — {{order_number}}',
        intro: '# Thanks for your order, {{customer_name}}.\n\nYour payment for order **{{order_number}}** has been received.',
        button_label: 'View your receipt',
        footer: 'If you have any questions about this order, just reply to this email.\n\nThanks,\n{{site_name}}',
    },
};

function TemplateCard({ template }: { template: Template }) {
    const defaults = DEFAULTS[template.key];
    const { data, setData, put, processing, errors } = useForm({
        subject: template.subject ?? defaults?.subject ?? '',
        intro: template.intro ?? defaults?.intro ?? '',
        button_label: template.button_label ?? defaults?.button_label ?? '',
        footer: template.footer ?? defaults?.footer ?? '',
        is_active: template.is_active,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        put(`/portal/admin/communications/email/templates/${template.key}`, { preserveScroll: true });
    }

    return (
        <form onSubmit={submit} className="neu flex flex-col gap-4 rounded-[16px] p-6">
            <div className="flex items-center justify-between">
                <h2 className="font-medium">{TEMPLATE_LABELS[template.key] ?? template.key}</h2>
                {template.customized && (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-2.5 py-1 text-[11px] font-medium text-emerald-500">
                        <CheckCircle2 size={11} />
                        Customized
                    </span>
                )}
            </div>

            <label className="flex items-center gap-2 text-sm text-ink">
                <input
                    type="checkbox"
                    checked={data.is_active}
                    onChange={(e) => setData('is_active', e.target.checked)}
                />
                Active — use this customization instead of the default copy
            </label>

            <Field label="Subject" htmlFor={`${template.key}-subject`} error={errors.subject}>
                <Input
                    id={`${template.key}-subject`}
                    className={inputClasses}
                    value={data.subject}
                    onChange={(e) => setData('subject', e.target.value)}
                />
            </Field>

            <Field label="Intro" htmlFor={`${template.key}-intro`} error={errors.intro}>
                <textarea
                    id={`${template.key}-intro`}
                    rows={4}
                    className={`${inputClasses} resize-none font-mono text-xs`}
                    value={data.intro}
                    onChange={(e) => setData('intro', e.target.value)}
                />
            </Field>

            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Button label" htmlFor={`${template.key}-button`} error={errors.button_label}>
                    <Input
                        id={`${template.key}-button`}
                        className={inputClasses}
                        value={data.button_label}
                        onChange={(e) => setData('button_label', e.target.value)}
                    />
                </Field>
            </div>

            <Field label="Footer / sign-off" htmlFor={`${template.key}-footer`} error={errors.footer}>
                <textarea
                    id={`${template.key}-footer`}
                    rows={3}
                    className={`${inputClasses} resize-none font-mono text-xs`}
                    value={data.footer}
                    onChange={(e) => setData('footer', e.target.value)}
                />
            </Field>

            <p className="text-xs text-dim">
                Available tokens:{' '}
                {template.tokens.map((token) => (
                    <code
                        key={token}
                        className="mr-1 rounded bg-canvas px-1.5 py-0.5 font-mono text-[11px] text-ink"
                    >
                        {`{{${token}}}`}
                    </code>
                ))}
            </p>

            <div className="flex justify-end">
                <Button type="submit" disabled={processing}>
                    Save
                </Button>
            </div>
        </form>
    );
}

export default function EmailTemplatesIndex({ templates }: { templates: Template[] }) {
    return (
        <PortalLayout>
            <Link
                href="/portal/admin/communications"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Communications
            </Link>
            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">Email templates</h1>
            <p className="mt-1 text-sm text-muted">
                Customize the copy of platform emails. Leaving a template inactive keeps the default
                KMD-branded copy.
            </p>

            <div className="mt-6 flex flex-col gap-6">
                {templates.map((template) => (
                    <TemplateCard key={template.key} template={template} />
                ))}
            </div>
        </PortalLayout>
    );
}
