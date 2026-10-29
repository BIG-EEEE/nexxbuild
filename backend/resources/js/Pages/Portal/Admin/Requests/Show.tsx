import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import { type ProjectRequestItem, type RequestPriority, type RequestStatus } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const STATUSES: { value: RequestStatus; label: string }[] = [
    { value: 'open', label: 'Open' },
    { value: 'in_progress', label: 'In Progress' },
    { value: 'awaiting_client', label: 'Awaiting Client' },
    { value: 'resolved', label: 'Resolved' },
    { value: 'closed', label: 'Closed' },
];

const PRIORITIES: { value: RequestPriority; label: string }[] = [
    { value: 'low', label: 'Low' },
    { value: 'normal', label: 'Normal' },
    { value: 'high', label: 'High' },
    { value: 'urgent', label: 'Urgent' },
];

export default function RequestShow({
    request,
    staff,
}: {
    request: ProjectRequestItem;
    staff: { id: number; name: string }[];
}) {
    const { data, setData, put, processing } = useForm({
        status: request.status,
        priority: request.priority,
        assigned_to: request.assignee?.id ?? ('' as number | ''),
    });

    const replyForm = useForm({ body: '', project_request_id: request.id });

    function submit(e: FormEvent) {
        e.preventDefault();
        put(`/portal/admin/requests/${request.id}`, { preserveScroll: true });
    }

    function sendReply(e: FormEvent) {
        e.preventDefault();
        replyForm.post(`/portal/projects/${request.project?.slug}/messages`, {
            preserveScroll: true,
            onSuccess: () => replyForm.reset('body'),
        });
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/requests"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                All requests
            </Link>

            <div className="mt-3 flex items-start justify-between gap-4">
                <div>
                    <div className="flex items-center gap-3">
                        <h1 className="font-display text-2xl font-semibold tracking-tight">
                            {request.title}
                        </h1>
                        <span
                            className={`rounded-full px-2.5 py-1 text-xs font-medium ${REQUEST_STATUS_STYLES[request.status]}`}
                        >
                            {STATUSES.find((s) => s.value === request.status)?.label}
                        </span>
                    </div>
                    <p className="mt-1 text-sm text-muted">
                        {request.project?.name} · {request.project?.client?.name ?? 'No client'} ·{' '}
                        {request.requester?.name ?? 'Unknown'}
                    </p>
                </div>
            </div>

            <div className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_280px]">
                <div className="flex flex-col gap-6">
                    <div className="neu rounded-[16px] p-6">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Description</p>
                        <p className="mt-2 whitespace-pre-line text-sm text-ink">{request.description}</p>
                    </div>

                    <div className="neu rounded-[16px] p-6">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Conversation
                        </p>
                        {(!request.messages || request.messages.length === 0) && (
                            <p className="mt-3 text-sm text-muted">No messages on this request yet.</p>
                        )}
                        <div className="mt-4 flex flex-col gap-4">
                            {request.messages?.map((message) => (
                                <div key={message.id}>
                                    <p className="text-sm font-medium text-ink">
                                        {message.author?.name ?? 'Someone'}
                                        <span className="ml-2 font-normal text-dim">
                                            {new Date(message.created_at).toLocaleString()}
                                        </span>
                                    </p>
                                    <p className="mt-1 text-sm text-muted">{message.body}</p>
                                </div>
                            ))}
                        </div>
                        <form
                            onSubmit={sendReply}
                            className="mt-5 flex flex-col gap-3 border-t border-divider pt-5"
                        >
                            <textarea
                                rows={3}
                                placeholder="Reply to this request…"
                                className={`${inputClasses} resize-none`}
                                value={replyForm.data.body}
                                onChange={(e) => replyForm.setData('body', e.target.value)}
                            />
                            <div className="flex justify-end">
                                <Button type="submit" size="sm" disabled={replyForm.processing}>
                                    Reply
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>

                <form onSubmit={submit} className="neu flex h-fit flex-col gap-4 rounded-[16px] p-6">
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">Triage</p>
                    <Field label="Status" htmlFor="status">
                        <select
                            id="status"
                            className={inputClasses}
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value as RequestStatus)}
                        >
                            {STATUSES.map((s) => (
                                <option key={s.value} value={s.value}>
                                    {s.label}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Priority" htmlFor="priority">
                        <select
                            id="priority"
                            className={inputClasses}
                            value={data.priority}
                            onChange={(e) => setData('priority', e.target.value as RequestPriority)}
                        >
                            {PRIORITIES.map((p) => (
                                <option key={p.value} value={p.value}>
                                    {p.label}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Assigned to" htmlFor="assigned_to">
                        <select
                            id="assigned_to"
                            className={inputClasses}
                            value={data.assigned_to}
                            onChange={(e) =>
                                setData('assigned_to', e.target.value ? Number(e.target.value) : '')
                            }
                        >
                            <option value="">Unassigned</option>
                            {staff.map((member) => (
                                <option key={member.id} value={member.id}>
                                    {member.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Button type="submit" disabled={processing} className="mt-1">
                        Save
                    </Button>
                </form>
            </div>
        </PortalLayout>
    );
}
