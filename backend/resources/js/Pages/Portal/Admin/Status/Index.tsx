import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type ServiceRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    internal_key: string | null;
    is_public: boolean;
    sort_order: number;
    current_status: 'operational' | 'degraded' | 'outage';
    observation_count: number;
};

const STATUS_BADGE = {
    operational: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    degraded: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    outage: 'bg-red-500/10 text-red-700 dark:text-red-300',
};

function ServiceRow({ service }: { service: ServiceRow }) {
    const { data, setData, put, processing } = useForm({
        name: service.name,
        description: service.description ?? '',
        is_public: service.is_public,
        sort_order: service.sort_order,
    });

    function save(e: FormEvent) {
        e.preventDefault();
        put(`/portal/admin/status/services/${service.id}`);
    }

    return (
        <form
            onSubmit={save}
            className="flex flex-col gap-3 border-b border-divider py-4 last:border-0 sm:flex-row sm:items-center sm:justify-between"
        >
            <div className="flex items-center gap-3">
                <span
                    className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${STATUS_BADGE[service.current_status]}`}
                >
                    {service.current_status}
                </span>
                <div>
                    <Input
                        className={`${inputClasses} h-9 w-48`}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                    />
                    <p className="mt-1 text-xs text-dim">
                        {service.internal_key ? `Auto-checked (${service.internal_key})` : 'Manual only'} ·{' '}
                        {service.observation_count} observations
                    </p>
                </div>
            </div>
            <div className="flex items-center gap-3">
                <label className="flex items-center gap-2 text-sm text-ink">
                    <input
                        type="checkbox"
                        checked={data.is_public}
                        onChange={(e) => setData('is_public', e.target.checked)}
                    />
                    Public
                </label>
                <Button type="submit" size="sm" variant="secondary" disabled={processing}>
                    Save
                </Button>
            </div>
        </form>
    );
}

export default function StatusIndex({
    settings,
    services,
}: {
    settings: {
        status_page_enabled: boolean;
        docs_url: string | null;
        status_support_title: string | null;
        status_support_description: string | null;
        status_support_link: string | null;
    };
    services: ServiceRow[];
}) {
    const { data, setData, put, processing, errors } = useForm({
        status_page_enabled: settings.status_page_enabled,
        docs_url: settings.docs_url ?? '',
        status_support_title: settings.status_support_title ?? '',
        status_support_description: settings.status_support_description ?? '',
        status_support_link: settings.status_support_link ?? '',
    });

    function saveSettings(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/status/settings');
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

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">System status</h1>
                <div className="flex items-center gap-4">
                    <a
                        href="/status"
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1.5 text-sm text-accent hover:underline"
                    >
                        View public page
                        <ExternalLink size={13} />
                    </a>
                    <Link
                        href="/portal/admin/status/incidents"
                        className="text-sm text-accent hover:underline"
                    >
                        Manage incidents
                    </Link>
                </div>
            </div>

            <div className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_360px]">
                <div className="neu rounded-[16px] p-6">
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">Services</p>
                    <div className="mt-3">
                        {services.map((service) => (
                            <ServiceRow key={service.id} service={service} />
                        ))}
                    </div>
                </div>

                <form onSubmit={saveSettings} className="neu flex flex-col gap-5 rounded-[16px] p-6">
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">Configuration</p>
                    <label className="flex items-center gap-2.5 text-sm text-ink">
                        <input
                            type="checkbox"
                            checked={data.status_page_enabled}
                            onChange={(e) => setData('status_page_enabled', e.target.checked)}
                        />
                        Publish the public status page
                    </label>
                    <Field label="Documentation URL" htmlFor="docs_url" error={errors.docs_url}>
                        <Input
                            id="docs_url"
                            className={inputClasses}
                            value={data.docs_url}
                            onChange={(e) => setData('docs_url', e.target.value)}
                            placeholder="https://docs.example.com"
                        />
                    </Field>
                    <Field
                        label="Support section title"
                        htmlFor="status_support_title"
                        error={errors.status_support_title}
                    >
                        <Input
                            id="status_support_title"
                            className={inputClasses}
                            value={data.status_support_title}
                            onChange={(e) => setData('status_support_title', e.target.value)}
                            placeholder="Need help?"
                        />
                    </Field>
                    <Field
                        label="Support description"
                        htmlFor="status_support_description"
                        error={errors.status_support_description}
                    >
                        <textarea
                            id="status_support_description"
                            rows={3}
                            className={`${inputClasses} resize-none`}
                            value={data.status_support_description}
                            onChange={(e) => setData('status_support_description', e.target.value)}
                        />
                    </Field>
                    <Field
                        label="Support link"
                        htmlFor="status_support_link"
                        error={errors.status_support_link}
                    >
                        <Input
                            id="status_support_link"
                            className={inputClasses}
                            value={data.status_support_link}
                            onChange={(e) => setData('status_support_link', e.target.value)}
                            placeholder="mailto:support@example.com"
                        />
                    </Field>
                    <Button type="submit" disabled={processing} className="self-start">
                        Save settings
                    </Button>
                </form>
            </div>
        </PortalLayout>
    );
}
