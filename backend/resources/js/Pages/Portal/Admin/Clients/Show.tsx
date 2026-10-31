import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Mail, MailWarning, Receipt } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { formatPrice } from '@/lib/formatPrice';
import { ORDER_STATUS_LABELS, ORDER_STATUS_STYLES } from '@/lib/orderStatus';
import { PAYMENT_STATUS_LABELS, PAYMENT_STATUS_STYLES } from '@/lib/paymentStatus';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { REQUEST_STATUS_LABELS, REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import {
    type Client,
    type ContactSubmission,
    type OrderRecord,
    type PricingCurrency,
    type ProjectActivityItem,
    type ProjectAssignment,
    type ProjectRequestItem,
    type ProjectStatus,
} from '@/types/models';

type EmailLogEntry = {
    id: number;
    template_key: string;
    recipient_email: string;
    subject: string;
    status: 'sent' | 'failed';
    error_message: string | null;
    created_at: string;
};

type TimelineEvent = { type: string; description: string; date: string };

type CommerceSummary = {
    total_orders: number;
    paid_orders: number;
    pending_orders: number;
    spend_by_currency: Record<string, number>;
};

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const CLOSED_STATUSES: ProjectStatus[] = ['completed', 'archived', 'cancelled'];

type MinimalUser = { id: number; name: string; email: string };
type MinimalProject = {
    id: number;
    name: string;
    slug: string;
    status: ProjectStatus;
    open_requests_count?: number;
    assignments?: ProjectAssignment[];
};
type PendingInvitation = { id: number; email: string; expires_at: string; created_at: string };

export default function ClientShow({
    client,
    users,
    projects,
    pendingInvitations,
    outstandingRequests,
    recentActivity,
    inquiries,
    orders,
    commerceSummary,
    emailLog,
    timeline,
}: {
    client: Client;
    users: MinimalUser[];
    projects: MinimalProject[];
    pendingInvitations: PendingInvitation[];
    outstandingRequests: ProjectRequestItem[];
    recentActivity: ProjectActivityItem[];
    inquiries: ContactSubmission[];
    orders: OrderRecord[];
    commerceSummary: CommerceSummary;
    emailLog: EmailLogEntry[];
    timeline: TimelineEvent[];
}) {
    const activeProjects = projects.filter((p) => !CLOSED_STATUSES.includes(p.status));
    const completedProjects = projects.filter((p) => CLOSED_STATUSES.includes(p.status));
    const clientForm = useForm({
        name: client.name,
        email: client.email ?? '',
        phone: client.phone ?? '',
        notes: client.notes ?? '',
    });

    const inviteForm = useForm({ email: '' });

    function saveClient(e: FormEvent) {
        e.preventDefault();
        clientForm.put(`/portal/admin/clients/${client.id}`);
    }

    function sendInvite(e: FormEvent) {
        e.preventDefault();
        inviteForm.post(`/portal/admin/clients/${client.id}/invite`, {
            preserveScroll: true,
            onSuccess: () => inviteForm.reset(),
        });
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/clients"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                All clients
            </Link>

            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">{client.name}</h1>

            <div className="mt-8 grid items-start gap-6 lg:grid-cols-2">
                <form onSubmit={saveClient} className="neu flex flex-col gap-4 rounded-[16px] p-6">
                    <h2 className="font-medium">Details</h2>
                    <Field label="Name" htmlFor="name" error={clientForm.errors.name}>
                        <Input
                            id="name"
                            className={inputClasses}
                            value={clientForm.data.name}
                            onChange={(e) => clientForm.setData('name', e.target.value)}
                        />
                    </Field>
                    <Field label="Email" htmlFor="email" error={clientForm.errors.email}>
                        <Input
                            id="email"
                            type="email"
                            className={inputClasses}
                            value={clientForm.data.email}
                            onChange={(e) => clientForm.setData('email', e.target.value)}
                        />
                    </Field>
                    <Field label="Phone" htmlFor="phone" error={clientForm.errors.phone}>
                        <Input
                            id="phone"
                            className={inputClasses}
                            value={clientForm.data.phone}
                            onChange={(e) => clientForm.setData('phone', e.target.value)}
                        />
                    </Field>
                    <Field label="Notes" htmlFor="notes" error={clientForm.errors.notes}>
                        <textarea
                            id="notes"
                            rows={3}
                            className={`${inputClasses} resize-none`}
                            value={clientForm.data.notes}
                            onChange={(e) => clientForm.setData('notes', e.target.value)}
                        />
                    </Field>
                    <div className="flex justify-end">
                        <Button type="submit" disabled={clientForm.processing}>
                            Save changes
                        </Button>
                    </div>
                </form>

                <div className="flex flex-col gap-6">
                    <div className="neu rounded-[16px] p-6">
                        <h2 className="font-medium">Portal access</h2>
                        <p className="mt-1 text-sm text-muted">
                            Invite someone at {client.name} to the client portal.
                        </p>
                        <form onSubmit={sendInvite} className="mt-4 flex gap-2">
                            <Input
                                type="email"
                                placeholder="name@company.com"
                                className={inputClasses}
                                value={inviteForm.data.email}
                                onChange={(e) => inviteForm.setData('email', e.target.value)}
                            />
                            <Button type="submit" disabled={inviteForm.processing} className="shrink-0">
                                <Mail size={15} />
                                Invite
                            </Button>
                        </form>
                        {inviteForm.errors.email && (
                            <p className="mt-1.5 text-xs text-red-500">{inviteForm.errors.email}</p>
                        )}

                        {users.length > 0 && (
                            <ul className="mt-5 flex flex-col gap-2 border-t border-divider pt-4">
                                {users.map((user) => (
                                    <li key={user.id} className="text-sm">
                                        <span className="text-ink">{user.name}</span>{' '}
                                        <span className="text-dim">{user.email}</span>
                                    </li>
                                ))}
                            </ul>
                        )}

                        {pendingInvitations.length > 0 && (
                            <div className="mt-5 border-t border-divider pt-4">
                                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    Pending invitations
                                </p>
                                <ul className="mt-2 flex flex-col gap-1.5">
                                    {pendingInvitations.map((invitation) => (
                                        <li key={invitation.id} className="text-sm text-muted">
                                            {invitation.email}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </div>

                    <div className="neu rounded-[16px] p-6">
                        <h2 className="font-medium">Projects</h2>
                        {projects.length === 0 ? (
                            <p className="mt-2 text-sm text-muted">No projects yet.</p>
                        ) : (
                            <div className="mt-3 flex flex-col gap-5">
                                {activeProjects.length > 0 && (
                                    <ProjectGroup label="Active" projects={activeProjects} />
                                )}
                                {completedProjects.length > 0 && (
                                    <ProjectGroup label="Completed" projects={completedProjects} />
                                )}
                            </div>
                        )}
                    </div>

                    {outstandingRequests.length > 0 && (
                        <div className="neu rounded-[16px] p-6">
                            <h2 className="font-medium">Outstanding requests</h2>
                            <ul className="mt-3 flex flex-col divide-y divide-divider">
                                {outstandingRequests.map((request) => (
                                    <li key={request.id} className="py-2.5">
                                        <Link
                                            href={`/portal/admin/requests/${request.id}`}
                                            className="flex items-center justify-between gap-3"
                                        >
                                            <span className="min-w-0 truncate text-sm text-ink hover:text-accent">
                                                {request.title}
                                            </span>
                                            <span
                                                className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ${REQUEST_STATUS_STYLES[request.status]}`}
                                            >
                                                {REQUEST_STATUS_LABELS[request.status]}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {recentActivity.length > 0 && (
                        <div className="neu rounded-[16px] p-6">
                            <h2 className="font-medium">Recent activity</h2>
                            <ul className="mt-3 flex flex-col divide-y divide-divider">
                                {recentActivity.map((activity) => (
                                    <li key={activity.id} className="py-2.5 text-sm text-ink">
                                        {activity.description}
                                        {activity.project && (
                                            <span className="ml-2 text-dim">— {activity.project.name}</span>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    {inquiries.length > 0 && (
                        <div className="neu rounded-[16px] p-6">
                            <h2 className="font-medium">How they got here</h2>
                            <ul className="mt-3 flex flex-col gap-2">
                                {inquiries.map((inquiry) => (
                                    <li key={inquiry.id} className="text-sm text-muted">
                                        Inquiry submitted {new Date(inquiry.created_at).toLocaleDateString()}
                                        {inquiry.service && ` — ${inquiry.service}`}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}

                    <div className="neu rounded-[16px] p-6">
                        <div className="flex items-center justify-between">
                            <h2 className="font-medium">Commerce history</h2>
                            <Receipt size={16} className="text-dim" />
                        </div>
                        {orders.length === 0 ? (
                            <p className="mt-2 text-sm text-muted">No orders yet.</p>
                        ) : (
                            <>
                                <div className="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-muted">
                                    <span>{commerceSummary.total_orders} orders</span>
                                    <span>{commerceSummary.paid_orders} paid</span>
                                    {commerceSummary.pending_orders > 0 && (
                                        <span>{commerceSummary.pending_orders} pending</span>
                                    )}
                                    {Object.entries(commerceSummary.spend_by_currency).map(
                                        ([currency, total]) => (
                                            <span key={currency} className="font-medium text-ink">
                                                {formatPrice(String(total), currency as PricingCurrency)}{' '}
                                                spent
                                            </span>
                                        ),
                                    )}
                                </div>
                                <ul className="mt-3 flex flex-col divide-y divide-divider">
                                    {orders.slice(0, 6).map((order) => (
                                        <li
                                            key={order.id}
                                            className="flex items-center justify-between gap-3 py-2.5"
                                        >
                                            <div className="min-w-0">
                                                <p className="truncate text-sm text-ink">
                                                    {order.order_number}
                                                </p>
                                                <p className="truncate text-xs text-dim">
                                                    {order.items?.map((item) => item.product_name).join(', ')}
                                                </p>
                                            </div>
                                            <div className="flex shrink-0 items-center gap-1.5">
                                                <span
                                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${PAYMENT_STATUS_STYLES[order.payment_status]}`}
                                                >
                                                    {PAYMENT_STATUS_LABELS[order.payment_status]}
                                                </span>
                                                <span
                                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${ORDER_STATUS_STYLES[order.status]}`}
                                                >
                                                    {ORDER_STATUS_LABELS[order.status]}
                                                </span>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            </>
                        )}
                    </div>

                    <div className="neu rounded-[16px] p-6">
                        <h2 className="font-medium">Communication history</h2>
                        {emailLog.length === 0 ? (
                            <p className="mt-2 text-sm text-muted">No emails sent to this client yet.</p>
                        ) : (
                            <ul className="mt-3 flex flex-col divide-y divide-divider">
                                {emailLog.map((log) => (
                                    <li key={log.id} className="flex items-start gap-2.5 py-2.5">
                                        {log.status === 'failed' ? (
                                            <MailWarning size={14} className="mt-0.5 shrink-0 text-red-500" />
                                        ) : (
                                            <Mail size={14} className="mt-0.5 shrink-0 text-dim" />
                                        )}
                                        <div className="min-w-0">
                                            <p className="truncate text-sm text-ink">{log.subject}</p>
                                            <p className="text-xs text-dim">
                                                {log.recipient_email} ·{' '}
                                                {new Date(log.created_at).toLocaleDateString()}
                                                {log.status === 'failed' && (
                                                    <span className="text-red-500"> · failed to send</span>
                                                )}
                                            </p>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    {timeline.length > 0 && (
                        <div className="neu rounded-[16px] p-6">
                            <h2 className="font-medium">Timeline</h2>
                            <ul className="mt-4 flex flex-col">
                                {timeline.map((event, i) => (
                                    <li
                                        key={`${event.type}-${event.date}-${i}`}
                                        className="relative flex gap-3 pb-6 last:pb-0"
                                    >
                                        {i < timeline.length - 1 && (
                                            <span className="absolute left-[5px] top-3 h-full w-px bg-divider" />
                                        )}
                                        <span className="relative mt-1.5 h-[11px] w-[11px] shrink-0 rounded-full border-2 border-accent bg-surface" />
                                        <div className="min-w-0 pb-0.5">
                                            <p className="text-sm text-ink">{event.description}</p>
                                            <p className="mt-0.5 text-xs text-dim">
                                                {new Date(event.date).toLocaleString()}
                                            </p>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </div>
            </div>
        </PortalLayout>
    );
}

function ProjectGroup({ label, projects }: { label: string; projects: MinimalProject[] }) {
    return (
        <div>
            <p className="text-xs font-semibold uppercase tracking-wider text-dim">{label}</p>
            <ul className="mt-2 flex flex-col divide-y divide-divider">
                {projects.map((project) => (
                    <li key={project.id} className="py-2.5">
                        <Link
                            href={`/portal/admin/projects/${project.slug}`}
                            className="flex items-center justify-between gap-3"
                        >
                            <span className="min-w-0 truncate text-sm text-ink hover:text-accent">
                                {project.name}
                            </span>
                            <span className="flex shrink-0 items-center gap-2">
                                {Boolean(project.open_requests_count) && (
                                    <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] font-medium text-accent">
                                        {project.open_requests_count} open
                                    </span>
                                )}
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${PROJECT_STATUS_STYLES[project.status]}`}
                                >
                                    {PROJECT_STATUS_LABELS[project.status]}
                                </span>
                            </span>
                        </Link>
                        {project.assignments && project.assignments.length > 0 && (
                            <p className="mt-1 text-xs text-dim">
                                {project.assignments
                                    .map((a) => a.user?.name)
                                    .filter(Boolean)
                                    .join(', ')}
                            </p>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}
