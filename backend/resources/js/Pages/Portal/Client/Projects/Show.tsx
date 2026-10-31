import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, Download, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { formatBytes } from '@/lib/formatBytes';
import { MILESTONE_STATUS_LABELS, MILESTONE_STATUS_STYLES } from '@/lib/milestoneStatus';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { REQUEST_STATUS_LABELS, REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import {
    type ProjectActivityItem,
    type ProjectFileItem,
    type ProjectMessage,
    type ProjectMilestone,
    type ProjectRequestItem,
    type ProjectStatus,
    type RequestCategory,
} from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const REQUEST_CATEGORIES: { value: RequestCategory; label: string }[] = [
    { value: 'content', label: 'Content' },
    { value: 'feedback', label: 'Feedback' },
    { value: 'correction', label: 'Correction' },
    { value: 'information', label: 'Information' },
    { value: 'approval', label: 'Approval' },
    { value: 'general', label: 'General' },
];

function MilestoneRow({ milestone }: { milestone: ProjectMilestone }) {
    const [showChangeForm, setShowChangeForm] = useState(false);
    const { data, setData, post, processing, reset } = useForm({
        action: 'approved' as 'approved' | 'changes_requested',
        comment: '',
    });

    function approve() {
        router.post(
            `/portal/milestones/${milestone.id}/approval`,
            { action: 'approved' },
            { preserveScroll: true },
        );
    }

    function submitChanges(e: FormEvent) {
        e.preventDefault();
        post(`/portal/milestones/${milestone.id}/approval`, {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setShowChangeForm(false);
            },
        });
    }

    const canAct = milestone.requires_client_approval && milestone.status === 'review';

    return (
        <div className="p-5">
            <div className="flex items-start justify-between gap-4">
                <div>
                    <div className="flex flex-wrap items-center gap-2">
                        <p className="font-medium text-ink">{milestone.title}</p>
                        <span
                            className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${MILESTONE_STATUS_STYLES[milestone.status]}`}
                        >
                            {MILESTONE_STATUS_LABELS[milestone.status]}
                        </span>
                    </div>
                    {milestone.description && (
                        <p className="mt-1 text-sm text-muted">{milestone.description}</p>
                    )}
                    {milestone.due_date && <p className="mt-1 text-xs text-dim">Due {milestone.due_date}</p>}
                </div>
                {canAct && !showChangeForm && (
                    <div className="flex shrink-0 gap-2">
                        <Button type="button" size="sm" onClick={approve}>
                            <Check size={14} />
                            Approve
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="secondary"
                            onClick={() => setShowChangeForm(true)}
                        >
                            Request changes
                        </Button>
                    </div>
                )}
            </div>
            {showChangeForm && (
                <form onSubmit={submitChanges} className="mt-4 flex flex-col gap-3">
                    <textarea
                        rows={2}
                        placeholder="What needs to change?"
                        className={`${inputClasses} resize-none`}
                        value={data.comment}
                        onChange={(e) => setData({ action: 'changes_requested', comment: e.target.value })}
                        required
                    />
                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => setShowChangeForm(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" size="sm" disabled={processing}>
                            Send
                        </Button>
                    </div>
                </form>
            )}
        </div>
    );
}

export default function ClientProjectShow({
    project,
}: {
    project: {
        id: number;
        slug: string;
        name: string;
        status: ProjectStatus;
        summary: string | null;
        start_date: string | null;
        end_date: string | null;
        milestones: ProjectMilestone[];
        requests: ProjectRequestItem[];
        messages: ProjectMessage[];
        activities: ProjectActivityItem[];
        files: ProjectFileItem[];
    };
}) {
    const [requestDialogOpen, setRequestDialogOpen] = useState(false);

    const completedMilestones = project.milestones.filter((m) => m.status === 'complete').length;
    const currentMilestone = project.milestones.find(
        (m) => m.status === 'in_progress' || m.status === 'review',
    );

    const requestForm = useForm({
        title: '',
        description: '',
        category: 'general' as RequestCategory,
    });

    const messageForm = useForm({ body: '', project_request_id: null as number | null });

    function submitRequest(e: FormEvent) {
        e.preventDefault();
        requestForm.post(`/portal/projects/${project.slug}/requests`, {
            preserveScroll: true,
            onSuccess: () => {
                requestForm.reset();
                setRequestDialogOpen(false);
            },
        });
    }

    function submitMessage(e: FormEvent) {
        e.preventDefault();
        messageForm.post(`/portal/projects/${project.slug}/messages`, {
            preserveScroll: true,
            onSuccess: () => messageForm.reset('body'),
        });
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/projects"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Projects
            </Link>
            <div className="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div className="flex items-center gap-3">
                        <h1 className="font-display text-2xl font-semibold tracking-tight">{project.name}</h1>
                        <span
                            className={`rounded-full px-2.5 py-1 text-xs font-medium ${PROJECT_STATUS_STYLES[project.status]}`}
                        >
                            {PROJECT_STATUS_LABELS[project.status]}
                        </span>
                    </div>
                    {project.summary && <p className="mt-2 max-w-xl text-sm text-muted">{project.summary}</p>}
                </div>
            </div>

            {project.milestones.length > 0 && (
                <section className="neu mt-8 rounded-[16px] p-6">
                    <div className="flex items-center justify-between">
                        <p className="text-sm font-medium text-ink">
                            {completedMilestones} of {project.milestones.length} milestones complete
                        </p>
                        {currentMilestone && (
                            <p className="text-sm text-muted">Current: {currentMilestone.title}</p>
                        )}
                    </div>
                    <div className="mt-3 h-1.5 overflow-hidden rounded-full bg-canvas">
                        <div
                            className="h-full rounded-full bg-accent transition-[width]"
                            style={{
                                width: `${project.milestones.length === 0 ? 0 : (completedMilestones / project.milestones.length) * 100}%`,
                            }}
                        />
                    </div>
                </section>
            )}

            <section className="mt-8">
                <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">Milestones</h2>
                <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                    {project.milestones.length === 0 && (
                        <p className="p-5 text-sm text-muted">No milestones shared yet.</p>
                    )}
                    {project.milestones.map((milestone) => (
                        <MilestoneRow key={milestone.id} milestone={milestone} />
                    ))}
                </div>
            </section>

            <section className="mt-8">
                <div className="flex items-center justify-between">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">Requests</h2>
                    <Button
                        type="button"
                        size="sm"
                        variant="secondary"
                        onClick={() => setRequestDialogOpen(true)}
                    >
                        <Plus size={14} />
                        New request
                    </Button>
                </div>
                <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                    {project.requests.length === 0 && (
                        <p className="p-5 text-sm text-muted">
                            Need something? Content changes, feedback, questions — submit a request and
                            we&apos;ll respond here.
                        </p>
                    )}
                    {project.requests.map((request) => (
                        <a
                            key={request.id}
                            href={`/portal/requests/${request.id}`}
                            className="flex items-center justify-between gap-4 p-4 transition-colors hover:bg-canvas"
                        >
                            <p className="text-sm text-ink">{request.title}</p>
                            <span
                                className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ${REQUEST_STATUS_STYLES[request.status]}`}
                            >
                                {REQUEST_STATUS_LABELS[request.status]}
                            </span>
                        </a>
                    ))}
                </div>
            </section>

            <section className="mt-8">
                <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">Files</h2>
                <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                    {project.files.length === 0 && (
                        <p className="p-5 text-sm text-muted">
                            Nothing shared yet — brand assets, drafts, and deliverables will show up here as
                            they&apos;re ready.
                        </p>
                    )}
                    {project.files.map((file) => (
                        <div key={file.id} className="flex items-center justify-between gap-4 p-4">
                            <div className="min-w-0">
                                <p className="truncate text-sm text-ink">{file.original_filename}</p>
                                <p className="text-xs text-dim">{formatBytes(file.size)}</p>
                            </div>
                            <a
                                href={`/portal/files/${file.id}/download`}
                                className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-ink"
                                aria-label={`Download ${file.original_filename}`}
                            >
                                <Download size={15} />
                            </a>
                        </div>
                    ))}
                </div>
            </section>

            <section className="mt-8">
                <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">Conversation</h2>
                <div className="neu mt-3 rounded-[16px] p-5">
                    {project.messages.length === 0 && (
                        <p className="text-sm text-muted">
                            Nothing here yet — say hello, ask a question, or share feedback.
                        </p>
                    )}
                    <div className="flex flex-col gap-4">
                        {project.messages.map((message) => (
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
                        onSubmit={submitMessage}
                        className="mt-5 flex flex-col gap-3 border-t border-divider pt-5"
                    >
                        <textarea
                            rows={2}
                            placeholder="Write a message…"
                            className={`${inputClasses} resize-none`}
                            value={messageForm.data.body}
                            onChange={(e) => messageForm.setData('body', e.target.value)}
                        />
                        <div className="flex justify-end">
                            <Button type="submit" size="sm" disabled={messageForm.processing}>
                                Send
                            </Button>
                        </div>
                    </form>
                </div>
            </section>

            {project.activities.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">Activity</h2>
                    <div className="neu mt-3 flex flex-col divide-y divide-divider rounded-[16px]">
                        {project.activities.map((activity) => (
                            <div key={activity.id} className="flex items-center justify-between gap-4 p-4">
                                <p className="text-sm text-ink">{activity.description}</p>
                                <span className="shrink-0 text-xs text-dim">
                                    {new Date(activity.created_at).toLocaleDateString()}
                                </span>
                            </div>
                        ))}
                    </div>
                </section>
            )}

            <Dialog open={requestDialogOpen} onOpenChange={setRequestDialogOpen}>
                <DialogContent size="sm">
                    <DialogHeader>
                        <DialogTitle>New request</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitRequest} className="flex flex-col gap-4">
                        <Field label="Title" htmlFor="req_title" error={requestForm.errors.title}>
                            <Input
                                id="req_title"
                                className={inputClasses}
                                value={requestForm.data.title}
                                onChange={(e) => requestForm.setData('title', e.target.value)}
                                autoFocus
                            />
                        </Field>
                        <Field label="Category" htmlFor="req_category">
                            <select
                                id="req_category"
                                className={inputClasses}
                                value={requestForm.data.category}
                                onChange={(e) =>
                                    requestForm.setData('category', e.target.value as RequestCategory)
                                }
                            >
                                {REQUEST_CATEGORIES.map((c) => (
                                    <option key={c.value} value={c.value}>
                                        {c.label}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            label="Description"
                            htmlFor="req_description"
                            error={requestForm.errors.description}
                        >
                            <textarea
                                id="req_description"
                                rows={4}
                                className={`${inputClasses} resize-none`}
                                value={requestForm.data.description}
                                onChange={(e) => requestForm.setData('description', e.target.value)}
                            />
                        </Field>
                        <div className="flex justify-end">
                            <Button type="submit" disabled={requestForm.processing}>
                                Submit
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </PortalLayout>
    );
}
