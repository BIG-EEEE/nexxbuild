import { Link, useForm } from '@inertiajs/react';
import { Download, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { type Client } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function ClientsIndex({ clients }: { clients: Client[] }) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        phone: '',
        notes: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/admin/clients', {
            onSuccess: () => {
                reset();
                setDialogOpen(false);
            },
        });
    }

    return (
        <PortalLayout>
            <div className="flex items-center justify-between gap-4">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Clients</h1>
                    <p className="mt-1 text-sm text-muted">
                        Every organization with a project or a portal login lives here.
                    </p>
                </div>
                <div className="flex items-center gap-3">
                    <a
                        href="/portal/admin/clients-export"
                        className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                    >
                        <Download size={14} />
                        Export CSV
                    </a>
                    <Button onClick={() => setDialogOpen(true)}>
                        <Plus size={16} />
                        New client
                    </Button>
                </div>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {clients.length === 0 && (
                    <p className="p-6 text-sm text-muted">
                        No clients yet. Add one manually, or convert an inquiry from the Inquiries inbox.
                    </p>
                )}
                {clients.map((client) => (
                    <Link
                        key={client.id}
                        href={`/portal/admin/clients/${client.id}`}
                        className="flex items-center justify-between gap-4 p-5 transition-colors hover:bg-canvas"
                    >
                        <div>
                            <p className="font-medium text-ink">{client.name}</p>
                            <p className="mt-0.5 text-sm text-muted">{client.email ?? 'No email on file'}</p>
                        </div>
                        <div className="flex shrink-0 items-center gap-4 text-xs text-dim">
                            <span>
                                {client.projects_count ?? 0}{' '}
                                {(client.projects_count ?? 0) === 1 ? 'project' : 'projects'}
                            </span>
                            <span>
                                {client.users_count ?? 0} {(client.users_count ?? 0) === 1 ? 'user' : 'users'}
                            </span>
                        </div>
                    </Link>
                ))}
            </div>

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent size="sm">
                    <DialogHeader>
                        <DialogTitle>New client</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submit} className="flex flex-col gap-4">
                        <Field label="Name" htmlFor="c_name" error={errors.name}>
                            <Input
                                id="c_name"
                                className={inputClasses}
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                autoFocus
                            />
                        </Field>
                        <Field label="Email (optional)" htmlFor="c_email" error={errors.email}>
                            <Input
                                id="c_email"
                                type="email"
                                className={inputClasses}
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                            />
                        </Field>
                        <Field label="Phone (optional)" htmlFor="c_phone" error={errors.phone}>
                            <Input
                                id="c_phone"
                                className={inputClasses}
                                value={data.phone}
                                onChange={(e) => setData('phone', e.target.value)}
                            />
                        </Field>
                        <Field label="Notes (optional)" htmlFor="c_notes" error={errors.notes}>
                            <textarea
                                id="c_notes"
                                rows={3}
                                className={`${inputClasses} resize-none`}
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                            />
                        </Field>
                        <div className="mt-2 flex justify-end">
                            <Button type="submit" disabled={processing}>
                                Add client
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </PortalLayout>
    );
}
