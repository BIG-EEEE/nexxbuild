import { Link } from '@inertiajs/react';
import { ArrowRight, Briefcase, Inbox, MessageSquare, UserPlus } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { MILESTONE_STATUS_LABELS, MILESTONE_STATUS_STYLES } from '@/lib/milestoneStatus';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { REQUEST_STATUS_LABELS, REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import {
    type ContactSubmission,
    type ProjectActivityItem,
    type ProjectMilestone,
    type ProjectRequestItem,
    type ProjectStatus,
} from '@/types/models';

type DashboardProject = {
    id: number;
    slug: string;
    name: string;
    status: ProjectStatus;
    client: { id: number; name: string } | null;
    updated_at: string;
};

type MyWorkSummary = {
    assignedProjectsCount: number;
    activeMilestonesCount: number;
    openRequestsCount: number;
};

export default function Dashboard({
    roles,
    myWork,
    openRequests,
    openRequestsCount,
    pendingInquiries,
    pendingInquiriesCount,
    recentlyConvertedClients,
    activeProjects,
    upcomingMilestones,
    recentActivity,
}: {
    roles: string[];
    myWork: MyWorkSummary;
    openRequests: ProjectRequestItem[] | null;
    openRequestsCount: number | null;
    pendingInquiries: ContactSubmission[] | null;
    pendingInquiriesCount: number | null;
    recentlyConvertedClients: ContactSubmission[] | null;
    activeProjects: DashboardProject[] | null;
    upcomingMilestones: ProjectMilestone[] | null;
    recentActivity: ProjectActivityItem[] | null;
}) {
    const hasNoOperationalView =
        openRequests === null &&
        pendingInquiries === null &&
        activeProjects === null &&
        recentActivity === null;
    const hasNoWork =
        myWork.assignedProjectsCount === 0 &&
        myWork.activeMilestonesCount === 0 &&
        myWork.openRequestsCount === 0;

    if (hasNoOperationalView && hasNoWork) {
        return (
            <PortalLayout>
                <h1 className="font-display text-2xl font-semibold tracking-tight">Dashboard</h1>
                <div className="neu mt-8 max-w-lg rounded-[16px] p-8 text-center">
                    <p className="font-medium text-ink">
                        Signed in as {roles.join(', ') || 'a user with no role assigned'}.
                    </p>
                    <p className="mt-2 text-sm text-muted">
                        Nothing&apos;s assigned to you yet — once you&apos;re added to a project team,
                        it&apos;ll show up here.
                    </p>
                </div>
            </PortalLayout>
        );
    }

    const needsAttention = [
        ...(pendingInquiries ?? []).map((inquiry) => ({ type: 'inquiry' as const, inquiry })),
        ...(openRequests ?? []).map((request) => ({ type: 'request' as const, request })),
    ];

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Dashboard</h1>

            {!hasNoWork && (
                <section className="mt-8">
                    <Link
                        href="/portal/my-work"
                        className="neu flex flex-wrap items-center justify-between gap-4 rounded-[16px] p-5 transition-colors hover:bg-surface/60"
                    >
                        <div className="flex items-center gap-3">
                            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent/10">
                                <Briefcase size={18} className="text-accent" />
                            </div>
                            <div>
                                <p className="text-sm font-medium text-ink">My work</p>
                                <p className="text-xs text-dim">
                                    {myWork.assignedProjectsCount} assigned{' '}
                                    {myWork.assignedProjectsCount === 1 ? 'project' : 'projects'} ·{' '}
                                    {myWork.activeMilestonesCount} active{' '}
                                    {myWork.activeMilestonesCount === 1 ? 'milestone' : 'milestones'} ·{' '}
                                    {myWork.openRequestsCount} open{' '}
                                    {myWork.openRequestsCount === 1 ? 'request' : 'requests'}
                                </p>
                            </div>
                        </div>
                        <ArrowRight size={14} className="shrink-0 text-dim" />
                    </Link>
                </section>
            )}

            {needsAttention.length > 0 && (
                <section className="mt-8">
                    <h2 className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-dim">
                        Needs attention
                        <span className="rounded-full bg-accent/10 px-1.5 py-0.5 text-[10px] font-semibold text-accent">
                            {(pendingInquiriesCount ?? 0) + (openRequestsCount ?? 0)}
                        </span>
                    </h2>
                    <div className="mt-3 flex flex-col gap-2">
                        {(pendingInquiries ?? []).map((inquiry) => (
                            <Link
                                key={`i-${inquiry.id}`}
                                href="/portal/admin/inquiries"
                                className="neu flex items-center justify-between gap-4 rounded-[14px] p-4 transition-colors hover:bg-surface/60"
                            >
                                <div className="flex items-center gap-3">
                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-accent/10">
                                        <Inbox size={14} className="text-accent" />
                                    </div>
                                    <div>
                                        <p className="text-sm font-medium text-ink">
                                            New inquiry from {inquiry.name}
                                        </p>
                                        <p className="text-xs text-dim">{inquiry.company ?? inquiry.email}</p>
                                    </div>
                                </div>
                                <ArrowRight size={14} className="shrink-0 text-dim" />
                            </Link>
                        ))}
                        {(openRequests ?? []).map((request) => (
                            <Link
                                key={`r-${request.id}`}
                                href={`/portal/admin/requests/${request.id}`}
                                className="neu flex items-center justify-between gap-4 rounded-[14px] p-4 transition-colors hover:bg-surface/60"
                            >
                                <div className="flex items-center gap-3">
                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-accent/10">
                                        <MessageSquare size={14} className="text-accent" />
                                    </div>
                                    <div>
                                        <p className="text-sm font-medium text-ink">{request.title}</p>
                                        <p className="text-xs text-dim">
                                            {request.project?.name} · {request.project?.client?.name}
                                        </p>
                                    </div>
                                </div>
                                <span
                                    className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ${REQUEST_STATUS_STYLES[request.status]}`}
                                >
                                    {REQUEST_STATUS_LABELS[request.status]}
                                </span>
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {activeProjects !== null && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Active projects
                    </h2>
                    {activeProjects.length === 0 ? (
                        <p className="mt-3 text-sm text-muted">No active projects right now.</p>
                    ) : (
                        <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {activeProjects.map((project) => (
                                <Link
                                    key={project.id}
                                    href={`/portal/admin/projects/${project.slug}`}
                                    className="neu flex flex-col gap-2 rounded-[16px] p-6 transition-colors hover:bg-surface/60"
                                >
                                    <div className="flex items-center justify-between gap-3">
                                        <p className="font-display font-semibold tracking-tight text-ink">
                                            {project.name}
                                        </p>
                                        <span
                                            className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ${PROJECT_STATUS_STYLES[project.status]}`}
                                        >
                                            {PROJECT_STATUS_LABELS[project.status]}
                                        </span>
                                    </div>
                                    {project.client && (
                                        <p className="text-sm text-muted">{project.client.name}</p>
                                    )}
                                </Link>
                            ))}
                        </div>
                    )}
                </section>
            )}

            {upcomingMilestones !== null && upcomingMilestones.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Upcoming milestones
                    </h2>
                    <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                        {upcomingMilestones.map((milestone) => (
                            <div key={milestone.id} className="flex items-center justify-between gap-4 p-4">
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium text-ink">{milestone.title}</p>
                                    <p className="mt-0.5 text-xs text-dim">
                                        {milestone.project?.name} · Due {milestone.due_date}
                                    </p>
                                </div>
                                <span
                                    className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ${MILESTONE_STATUS_STYLES[milestone.status]}`}
                                >
                                    {MILESTONE_STATUS_LABELS[milestone.status]}
                                </span>
                            </div>
                        ))}
                    </div>
                </section>
            )}

            {recentlyConvertedClients !== null && recentlyConvertedClients.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Recently converted clients
                    </h2>
                    <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                        {recentlyConvertedClients.map((submission) => (
                            <Link
                                key={submission.id}
                                href={
                                    submission.converted_client
                                        ? `/portal/admin/clients/${submission.converted_client.id}`
                                        : '/portal/admin/inquiries'
                                }
                                className="flex items-center justify-between gap-4 p-4 transition-colors hover:bg-canvas"
                            >
                                <div className="flex items-center gap-3">
                                    <UserPlus size={16} className="shrink-0 text-emerald-500" />
                                    <p className="text-sm text-ink">
                                        {submission.converted_client?.name ?? submission.name}
                                    </p>
                                </div>
                                <ArrowRight size={14} className="shrink-0 text-dim" />
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {recentActivity !== null && recentActivity.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Recent activity
                    </h2>
                    <div className="neu mt-3 flex flex-col divide-y divide-divider rounded-[16px]">
                        {recentActivity.map((activity) => (
                            <div key={activity.id} className="flex items-center justify-between gap-4 p-4">
                                <p className="text-sm text-ink">
                                    {activity.description}
                                    {activity.project && (
                                        <span className="ml-2 text-dim">— {activity.project.name}</span>
                                    )}
                                </p>
                                <span className="shrink-0 text-xs text-dim">
                                    {new Date(activity.created_at).toLocaleDateString()}
                                </span>
                            </div>
                        ))}
                    </div>
                </section>
            )}
        </PortalLayout>
    );
}
