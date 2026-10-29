import { router } from '@inertiajs/react';
import { ChevronDown, ChevronUp, Plus, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { MILESTONE_STATUS_STYLES } from '@/lib/milestoneStatus';
import { type MilestoneStatus, type ProjectMilestone } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const STATUSES: { value: MilestoneStatus; label: string }[] = [
    { value: 'upcoming', label: 'Upcoming' },
    { value: 'in_progress', label: 'In Progress' },
    { value: 'review', label: 'In Review' },
    { value: 'approved', label: 'Approved' },
    { value: 'complete', label: 'Complete' },
    { value: 'blocked', label: 'Blocked' },
];

type Draft = {
    title: string;
    description: string;
    status: MilestoneStatus;
    due_date: string;
    client_visible: boolean;
    requires_client_approval: boolean;
};

const emptyDraft: Draft = {
    title: '',
    description: '',
    status: 'upcoming',
    due_date: '',
    client_visible: true,
    requires_client_approval: false,
};

export function MilestoneManager({
    projectSlug,
    milestones,
}: {
    projectSlug: string;
    milestones: ProjectMilestone[];
}) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const [draft, setDraft] = useState<Draft>(emptyDraft);
    const [adding, setAdding] = useState(false);

    function startEdit(milestone: ProjectMilestone) {
        setEditingId(milestone.id);
        setAdding(false);
        setDraft({
            title: milestone.title,
            description: milestone.description ?? '',
            status: milestone.status,
            due_date: milestone.due_date ?? '',
            client_visible: milestone.client_visible,
            requires_client_approval: milestone.requires_client_approval,
        });
    }

    function startAdd() {
        setEditingId(null);
        setAdding(true);
        setDraft(emptyDraft);
    }

    function cancel() {
        setEditingId(null);
        setAdding(false);
        setDraft(emptyDraft);
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        const url = editingId
            ? `/portal/admin/website/projects/${projectSlug}/milestones/${editingId}`
            : `/portal/admin/website/projects/${projectSlug}/milestones`;
        const method = editingId ? 'put' : 'post';

        router[method](url, draft, { preserveScroll: true, onSuccess: cancel });
    }

    function destroy(milestone: ProjectMilestone) {
        if (!confirm(`Delete milestone "${milestone.title}"?`)) return;
        router.delete(`/portal/admin/website/projects/${projectSlug}/milestones/${milestone.id}`, {
            preserveScroll: true,
        });
    }

    function move(index: number, direction: -1 | 1) {
        const next = [...milestones];
        const swapIndex = index + direction;
        if (swapIndex < 0 || swapIndex >= next.length) return;
        [next[index], next[swapIndex]] = [next[swapIndex], next[index]];
        router.post(
            `/portal/admin/website/projects/${projectSlug}/milestones-reorder`,
            { order: next.map((m) => m.id) },
            { preserveScroll: true },
        );
    }

    return (
        <div className="flex flex-col gap-4">
            <div className="neu divide-y divide-divider rounded-[16px]">
                {milestones.length === 0 && <p className="p-5 text-sm text-muted">No milestones yet.</p>}
                {milestones.map((milestone, index) => (
                    <div key={milestone.id} className="flex items-start justify-between gap-4 p-5">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="font-medium text-ink">{milestone.title}</p>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${MILESTONE_STATUS_STYLES[milestone.status]}`}
                                >
                                    {STATUSES.find((s) => s.value === milestone.status)?.label}
                                </span>
                                {!milestone.client_visible && (
                                    <span className="rounded-full bg-dim/10 px-2 py-0.5 text-[11px] text-dim">
                                        Hidden from client
                                    </span>
                                )}
                                {milestone.requires_client_approval && (
                                    <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] text-accent">
                                        Needs approval
                                    </span>
                                )}
                            </div>
                            {milestone.description && (
                                <p className="mt-1 text-sm text-muted">{milestone.description}</p>
                            )}
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <button
                                type="button"
                                onClick={() => move(index, -1)}
                                disabled={index === 0}
                                className="flex h-7 w-7 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-ink disabled:opacity-30"
                                aria-label="Move up"
                            >
                                <ChevronUp size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => move(index, 1)}
                                disabled={index === milestones.length - 1}
                                className="flex h-7 w-7 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-ink disabled:opacity-30"
                                aria-label="Move down"
                            >
                                <ChevronDown size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => startEdit(milestone)}
                                className="px-2 text-sm text-muted hover:text-ink"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={() => destroy(milestone)}
                                className="flex h-7 w-7 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label="Delete milestone"
                            >
                                <Trash2 size={14} />
                            </button>
                        </div>
                    </div>
                ))}
            </div>

            {!adding && editingId === null && (
                <Button type="button" variant="secondary" onClick={startAdd} className="w-fit">
                    <Plus size={15} />
                    Add milestone
                </Button>
            )}

            {(adding || editingId !== null) && (
                <form onSubmit={submit} className="neu flex flex-col gap-4 rounded-[16px] p-6">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label className="mb-1.5 block text-sm font-medium text-ink">Title</label>
                            <input
                                className={inputClasses}
                                value={draft.title}
                                onChange={(e) => setDraft({ ...draft, title: e.target.value })}
                                required
                            />
                        </div>
                        <div>
                            <label className="mb-1.5 block text-sm font-medium text-ink">Status</label>
                            <select
                                className={inputClasses}
                                value={draft.status}
                                onChange={(e) =>
                                    setDraft({ ...draft, status: e.target.value as MilestoneStatus })
                                }
                            >
                                {STATUSES.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                    <div>
                        <label className="mb-1.5 block text-sm font-medium text-ink">
                            Description (optional)
                        </label>
                        <textarea
                            rows={2}
                            className={`${inputClasses} resize-none`}
                            value={draft.description}
                            onChange={(e) => setDraft({ ...draft, description: e.target.value })}
                        />
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label className="mb-1.5 block text-sm font-medium text-ink">
                                Due date (optional)
                            </label>
                            <input
                                type="date"
                                className={inputClasses}
                                value={draft.due_date}
                                onChange={(e) => setDraft({ ...draft, due_date: e.target.value })}
                            />
                        </div>
                        <div className="flex flex-col justify-end gap-2 pb-2.5">
                            <label className="flex items-center gap-2 text-sm text-ink">
                                <input
                                    type="checkbox"
                                    checked={draft.client_visible}
                                    onChange={(e) => setDraft({ ...draft, client_visible: e.target.checked })}
                                />
                                Visible to client
                            </label>
                            <label className="flex items-center gap-2 text-sm text-ink">
                                <input
                                    type="checkbox"
                                    checked={draft.requires_client_approval}
                                    onChange={(e) =>
                                        setDraft({ ...draft, requires_client_approval: e.target.checked })
                                    }
                                />
                                Requires client approval
                            </label>
                        </div>
                    </div>
                    <div className="flex justify-end gap-3">
                        <Button type="button" variant="ghost" onClick={cancel}>
                            Cancel
                        </Button>
                        <Button type="submit">{editingId ? 'Save changes' : 'Add milestone'}</Button>
                    </div>
                </form>
            )}
        </div>
    );
}
