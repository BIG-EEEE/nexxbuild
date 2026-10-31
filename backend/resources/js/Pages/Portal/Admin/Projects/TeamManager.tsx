import { router, useForm } from '@inertiajs/react';
import { UserPlus, X } from 'lucide-react';
import { type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { PROJECT_ASSIGNMENT_ROLES, PROJECT_ASSIGNMENT_ROLE_LABELS } from '@/lib/projectAssignmentRole';
import { type ProjectAssignment, type ProjectAssignmentRole } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

/**
 * "Who is working on this?" (M9 §5) — team roster with an add form and
 * remove buttons, shown only when `canManage` (manage-all-projects); a
 * Developer sees the same roster read-only via the parent workspace page.
 */
export function TeamManager({
    projectSlug,
    assignments,
    staff,
    canManage,
}: {
    projectSlug: string;
    assignments: ProjectAssignment[];
    staff: { id: number; name: string }[];
    canManage: boolean;
}) {
    const assignedIds = new Set(assignments.map((a) => a.user_id));
    const available = staff.filter((member) => !assignedIds.has(member.id));

    const { data, setData, post, processing, errors, reset } = useForm<{
        user_id: number | '';
        role: ProjectAssignmentRole;
    }>({
        user_id: '',
        role: 'developer',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post(`/portal/admin/website/projects/${projectSlug}/assignments`, {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    }

    function remove(assignment: ProjectAssignment) {
        if (!confirm(`Remove ${assignment.user?.name} from this project?`)) return;
        router.delete(`/portal/admin/website/projects/${projectSlug}/assignments/${assignment.id}`, {
            preserveScroll: true,
        });
    }

    return (
        <div className="flex flex-col gap-4">
            <div className="neu divide-y divide-divider rounded-[16px]">
                {assignments.length === 0 && (
                    <p className="p-5 text-sm text-muted">
                        Nobody&apos;s on this project team yet — assign staff so they can see and work on it.
                    </p>
                )}
                {assignments.map((assignment) => (
                    <div key={assignment.id} className="flex items-center justify-between gap-4 p-5">
                        <div className="min-w-0">
                            <p className="truncate font-medium text-ink">{assignment.user?.name}</p>
                            <p className="mt-0.5 text-sm text-dim">
                                {PROJECT_ASSIGNMENT_ROLE_LABELS[assignment.role]}
                                {assignment.user?.email && ` · ${assignment.user.email}`}
                            </p>
                        </div>
                        {canManage && (
                            <button
                                type="button"
                                onClick={() => remove(assignment)}
                                className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Remove ${assignment.user?.name}`}
                            >
                                <X size={15} />
                            </button>
                        )}
                    </div>
                ))}
            </div>

            {canManage && (
                <form
                    onSubmit={submit}
                    className="neu flex flex-col gap-4 rounded-[16px] p-6 sm:flex-row sm:items-end"
                >
                    <div className="flex-1">
                        <label className="mb-1.5 block text-sm font-medium text-ink" htmlFor="user_id">
                            Staff member
                        </label>
                        <select
                            id="user_id"
                            className={inputClasses}
                            value={data.user_id}
                            onChange={(e) => setData('user_id', e.target.value ? Number(e.target.value) : '')}
                        >
                            <option value="">
                                {available.length === 0 ? 'Everyone is already assigned' : 'Choose someone…'}
                            </option>
                            {available.map((member) => (
                                <option key={member.id} value={member.id}>
                                    {member.name}
                                </option>
                            ))}
                        </select>
                        {errors.user_id && <p className="mt-1.5 text-xs text-red-500">{errors.user_id}</p>}
                    </div>
                    <div className="sm:w-44">
                        <label className="mb-1.5 block text-sm font-medium text-ink" htmlFor="role">
                            Role
                        </label>
                        <select
                            id="role"
                            className={inputClasses}
                            value={data.role}
                            onChange={(e) => setData('role', e.target.value as ProjectAssignmentRole)}
                        >
                            {PROJECT_ASSIGNMENT_ROLES.map((role) => (
                                <option key={role} value={role}>
                                    {PROJECT_ASSIGNMENT_ROLE_LABELS[role]}
                                </option>
                            ))}
                        </select>
                    </div>
                    <Button type="submit" disabled={processing || !data.user_id} className="shrink-0">
                        <UserPlus size={15} />
                        Assign
                    </Button>
                </form>
            )}
        </div>
    );
}
