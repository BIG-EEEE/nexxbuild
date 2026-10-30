import { Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Power, UserCog } from 'lucide-react';
import { useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { type ProjectStatus } from '@/types/models';

const ROLES = ['Super Admin', 'Admin', 'Project Manager', 'Developer'] as const;

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type StaffMember = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    created_at: string;
};

type AssignedProject = {
    id: number;
    name: string;
    slug: string;
    status: ProjectStatus;
    open_requests_count?: number;
};

type ActivityItem = {
    id: number;
    description: string;
    created_at: string;
    project: { id: number; name: string; slug: string } | null;
};

export default function TeamMemberShow({
    member,
    role,
    assignedProjects,
    recentActivity,
}: {
    member: StaffMember;
    role: string | null;
    assignedProjects: AssignedProject[];
    recentActivity: ActivityItem[];
}) {
    const headless = usePage<{ headless?: boolean }>().props.headless ?? false;
    const [currentRole, setCurrentRole] = useState(role ?? 'Developer');

    function saveRole(nextRole: string) {
        setCurrentRole(nextRole);
        router.put(
            `/portal/admin/team/${member.id}/role`,
            { role: nextRole },
            { preserveScroll: true, onError: () => setCurrentRole(role ?? 'Developer') },
        );
    }

    function toggleActive() {
        const verb = member.is_active ? 'deactivate' : 'reactivate';
        if (confirm(`Are you sure you want to ${verb} ${member.name}?`)) {
            router.patch(`/portal/admin/team/${member.id}/active`, {}, { preserveScroll: true });
        }
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/team"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                All team members
            </Link>

            <div className="mt-3 flex flex-wrap items-center gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">{member.name}</h1>
                {!member.is_active && (
                    <span className="rounded-full bg-red-500/10 px-2.5 py-0.5 text-xs font-semibold text-red-600 dark:text-red-400">
                        Deactivated
                    </span>
                )}
            </div>
            <p className="mt-1 text-sm text-muted">{member.email}</p>

            <div className="mt-8 grid items-start gap-6 lg:grid-cols-2">
                <div className="neu flex flex-col gap-4 rounded-[16px] p-6">
                    <h2 className="font-medium">Role & access</h2>
                    <div>
                        <label htmlFor="role" className="text-sm text-muted">
                            Role
                        </label>
                        <select
                            id="role"
                            value={currentRole}
                            onChange={(e) => saveRole(e.target.value)}
                            className={`${inputClasses} mt-1.5`}
                        >
                            {ROLES.map((r) => (
                                <option key={r} value={r}>
                                    {r}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="flex items-center justify-between rounded-[12px] border border-divider p-4">
                        <div>
                            <p className="text-sm font-medium text-ink">
                                {member.is_active ? 'Active' : 'Deactivated'}
                            </p>
                            <p className="text-xs text-dim">
                                {member.is_active
                                    ? 'Can sign in and access the portal.'
                                    : 'Cannot sign in until reactivated.'}
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={toggleActive}
                            className={`flex h-9 w-9 items-center justify-center rounded-[10px] transition-colors ${
                                member.is_active
                                    ? 'text-dim hover:bg-canvas hover:text-red-500'
                                    : 'text-dim hover:bg-canvas hover:text-emerald-500'
                            }`}
                            aria-label={member.is_active ? 'Deactivate' : 'Reactivate'}
                        >
                            <Power size={16} />
                        </button>
                    </div>
                    <p className="text-xs text-dim">
                        Joined {new Date(member.created_at).toLocaleDateString()}
                    </p>
                </div>

                <div className="flex flex-col gap-6">
                    <div className="neu rounded-[16px] p-6">
                        <h2 className="font-medium">Assigned projects</h2>
                        {assignedProjects.length === 0 ? (
                            <p className="mt-2 text-sm text-muted">Not assigned to any projects.</p>
                        ) : (
                            <ul className="mt-3 flex flex-col divide-y divide-divider">
                                {assignedProjects.map((project) => (
                                    <li key={project.id} className="py-2.5">
                                        <Link
                                            href={
                                                headless
                                                    ? `/portal/admin/website/projects/${project.slug}/edit`
                                                    : `/portal/admin/projects/${project.slug}`
                                            }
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
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    <div className="neu rounded-[16px] p-6">
                        <div className="flex items-center justify-between">
                            <h2 className="font-medium">Recent activity</h2>
                            <UserCog size={16} className="text-dim" />
                        </div>
                        {recentActivity.length === 0 ? (
                            <p className="mt-2 text-sm text-muted">No recorded activity yet.</p>
                        ) : (
                            <ul className="mt-3 flex flex-col divide-y divide-divider">
                                {recentActivity.map((activity) => (
                                    <li key={activity.id} className="py-2.5 text-sm text-ink">
                                        {activity.description}
                                        {activity.project && (
                                            <span className="ml-2 text-dim">— {activity.project.name}</span>
                                        )}
                                        <p className="mt-0.5 text-xs text-dim">
                                            {new Date(activity.created_at).toLocaleString()}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </div>
            </div>
        </PortalLayout>
    );
}
