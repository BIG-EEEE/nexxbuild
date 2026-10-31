import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type IncidentStatus = 'investigating' | 'identified' | 'monitoring' | 'resolved';

type IncidentItem = {
    id: number;
    title: string;
    status: IncidentStatus;
    description: string | null;
    is_public: boolean;
    started_at: string;
    resolved_at: string | null;
    services: { id: number; name: string }[];
    updates: {
        id: number;
        status: string;
        message: string;
        created_at: string;
        author: { name: string } | null;
    }[];
};

function NewIncidentDialog({ services }: { services: { id: number; name: string }[] }) {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, reset } = useForm({
        title: '',
        status: 'investigating' as IncidentStatus,
        description: '',
        is_public: true,
        started_at: new Date().toISOString().slice(0, 16),
        service_ids: [] as number[],
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/admin/status/incidents', {
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button size="sm">
                    <Plus size={14} />
                    New incident
                </Button>
            </DialogTrigger>
            <DialogContent size="md">
                <DialogHeader>
                    <DialogTitle>New incident</DialogTitle>
                    <DialogDescription>
                        Real incidents only — this appears on the public status page.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <Field label="Title" htmlFor="incident_title">
                        <Input
                            id="incident_title"
                            className={inputClasses}
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                        />
                    </Field>
                    <Field label="Status" htmlFor="incident_status">
                        <select
                            id="incident_status"
                            className={inputClasses}
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value as IncidentStatus)}
                        >
                            <option value="investigating">Investigating</option>
                            <option value="identified">Identified</option>
                            <option value="monitoring">Monitoring</option>
                            <option value="resolved">Resolved</option>
                        </select>
                    </Field>
                    <Field label="Started at" htmlFor="incident_started_at">
                        <Input
                            id="incident_started_at"
                            type="datetime-local"
                            className={inputClasses}
                            value={data.started_at}
                            onChange={(e) => setData('started_at', e.target.value)}
                        />
                    </Field>
                    <Field label="Description" htmlFor="incident_description">
                        <textarea
                            id="incident_description"
                            rows={3}
                            className={`${inputClasses} resize-none`}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                        />
                    </Field>
                    {services.length > 0 && (
                        <div>
                            <p className="mb-2 text-sm font-medium text-ink">Affected services</p>
                            <div className="flex flex-wrap gap-2">
                                {services.map((service) => {
                                    const active = data.service_ids.includes(service.id);

                                    return (
                                        <button
                                            key={service.id}
                                            type="button"
                                            onClick={() =>
                                                setData(
                                                    'service_ids',
                                                    active
                                                        ? data.service_ids.filter((id) => id !== service.id)
                                                        : [...data.service_ids, service.id],
                                                )
                                            }
                                            className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                                                active
                                                    ? 'border-accent bg-accent/10 text-accent'
                                                    : 'border-divider text-dim hover:text-ink'
                                            }`}
                                        >
                                            {service.name}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    )}
                    <label className="flex items-center gap-2.5 text-sm text-ink">
                        <input
                            type="checkbox"
                            checked={data.is_public}
                            onChange={(e) => setData('is_public', e.target.checked)}
                        />
                        Show on the public status page
                    </label>
                    <Button type="submit" disabled={processing} className="self-end">
                        Create incident
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function UpdateForm({ incident }: { incident: IncidentItem }) {
    const { data, setData, post, processing, reset } = useForm({
        status: incident.status,
        message: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post(`/portal/admin/status/incidents/${incident.id}/updates`, { onSuccess: () => reset('message') });
    }

    return (
        <form onSubmit={submit} className="mt-4 flex flex-col gap-2.5 border-t border-divider pt-4">
            <div className="flex gap-2">
                <select
                    className={`${inputClasses} h-9`}
                    value={data.status}
                    onChange={(e) => setData('status', e.target.value as IncidentStatus)}
                >
                    <option value="investigating">Investigating</option>
                    <option value="identified">Identified</option>
                    <option value="monitoring">Monitoring</option>
                    <option value="resolved">Resolved</option>
                </select>
                <Input
                    className={`${inputClasses} h-9 flex-1`}
                    placeholder="What's happening now?"
                    value={data.message}
                    onChange={(e) => setData('message', e.target.value)}
                />
                <Button type="submit" size="sm" disabled={processing}>
                    Post
                </Button>
            </div>
        </form>
    );
}

export default function StatusIncidents({
    incidents,
    services,
}: {
    incidents: IncidentItem[];
    services: { id: number; name: string }[];
}) {
    return (
        <PortalLayout>
            <Link
                href="/portal/admin/status"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                System status
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">Incidents</h1>
                <NewIncidentDialog services={services} />
            </div>

            {incidents.length === 0 ? (
                <div className="neu mt-8 max-w-lg rounded-[16px] p-8 text-center">
                    <p className="font-medium text-ink">No incidents recorded.</p>
                    <p className="mt-2 text-sm text-muted">
                        Nothing to show yet — create one only when something real is happening.
                    </p>
                </div>
            ) : (
                <div className="mt-8 flex flex-col gap-4">
                    {incidents.map((incident) => (
                        <div key={incident.id} className="neu rounded-[16px] p-6">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p className="font-display text-lg font-semibold tracking-tight">
                                        {incident.title}
                                    </p>
                                    <p className="mt-1 text-xs text-dim">
                                        {incident.is_public ? 'Public' : 'Private'} ·{' '}
                                        {incident.services.map((s) => s.name).join(', ') ||
                                            'No services tagged'}
                                    </p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <span className="rounded-full bg-canvas px-2.5 py-0.5 text-[11px] font-semibold capitalize text-muted">
                                        {incident.status}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (confirm('Delete this incident permanently?')) {
                                                router.delete(
                                                    `/portal/admin/status/incidents/${incident.id}`,
                                                );
                                            }
                                        }}
                                        className="rounded-[8px] p-1.5 text-dim hover:bg-canvas hover:text-red-500"
                                        aria-label="Delete incident"
                                    >
                                        <Trash2 size={14} />
                                    </button>
                                </div>
                            </div>
                            {incident.description && (
                                <p className="mt-3 text-sm text-muted">{incident.description}</p>
                            )}
                            {incident.updates.length > 0 && (
                                <ul className="mt-4 flex flex-col gap-2">
                                    {incident.updates.map((update) => (
                                        <li key={update.id} className="text-xs text-dim">
                                            <span className="font-medium capitalize text-ink">
                                                {update.status}
                                            </span>{' '}
                                            — {update.message} ·{' '}
                                            {new Date(update.created_at).toLocaleString()}
                                            {update.author && ` · ${update.author.name}`}
                                        </li>
                                    ))}
                                </ul>
                            )}
                            <UpdateForm incident={incident} />
                        </div>
                    ))}
                </div>
            )}
        </PortalLayout>
    );
}
