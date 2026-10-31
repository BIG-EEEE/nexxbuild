import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    Briefcase,
    CheckCircle2,
    FolderCheck,
    Inbox,
    MessageSquare,
    Plus,
    UserCog,
    UserPlus,
    Users,
} from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { INQUIRY_STATUS_STYLES } from '@/lib/inquiryStatus';
import { MILESTONE_STATUS_LABELS, MILESTONE_STATUS_STYLES } from '@/lib/milestoneStatus';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { REQUEST_STATUS_LABELS, REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import {
    type InquiryStatus,
    type Project,
    type ProjectActivityItem,
    type ProjectMilestone,
    type ProjectRequestItem,
} from '@/types/models';

type Overview = {
    newInquiries: number;
    openRequests: number;
    activeProjects: number;
    pendingApprovals: number;
    activeClients: number;
    completedProjects: number;
};

type PipelineStage = { status: InquiryStatus; label: string; count: number };

/**
 * The Super Admin executive view (M10 §4) — "understand the state of my
 * agency in a few seconds." Every number here is a real aggregate query
 * (DashboardController::executiveDashboard); there is no client-side role
 * check hiding data that was already sent — a Developer or Client never
 * receives this payload at all.
 */
export default function ExecutiveDashboard({
    overview,
    inquiryPipeline,
    projectsRequiringAttention,
    activeProjects,
    upcomingMilestones,
    milestonesAwaitingApproval,
    openRequests,
    recentlyCompletedProjects,
    recentActivity,
    canCreateProjects,
    canManageClients,
    canViewClients,
    canManageWebsite,
    canManageTeam,
}: {
    overview: Overview;
    inquiryPipeline: PipelineStage[];
    projectsRequiringAttention: Project[];
    activeProjects: Project[];
    upcomingMilestones: ProjectMilestone[];
    milestonesAwaitingApproval: ProjectMilestone[];
    openRequests: ProjectRequestItem[];
    recentlyCompletedProjects: Project[];
    recentActivity: ProjectActivityItem[];
    canCreateProjects: boolean;
    canManageClients: boolean;
    canViewClients: boolean;
    canManageWebsite: boolean;
    canManageTeam: boolean;
}) {
    const overviewTiles = [
        {
            label: 'New inquiries',
            value: overview.newInquiries,
            href: '/portal/admin/inquiries',
            icon: Inbox,
        },
        {
            label: 'Open requests',
            value: overview.openRequests,
            href: '/portal/admin/requests',
            icon: MessageSquare,
        },
        {
            label: 'Active projects',
            value: overview.activeProjects,
            href: '/portal/admin/projects',
            icon: Briefcase,
        },
        {
            label: 'Pending approvals',
            value: overview.pendingApprovals,
            href: '/portal/admin/projects',
            icon: CheckCircle2,
        },
        {
            label: 'Active clients',
            value: overview.activeClients,
            href: '/portal/admin/clients',
            icon: Users,
        },
        {
            label: 'Completed projects',
            value: overview.completedProjects,
            href: '/portal/admin/website/projects',
            icon: FolderCheck,
        },
    ];

    const needsAttention = [
        ...milestonesAwaitingApproval.map((milestone) => ({ type: 'milestone' as const, milestone })),
        ...openRequests.slice(0, 4).map((request) => ({ type: 'request' as const, request })),
    ];

    const quickActions = [
        canCreateProjects && {
            label: 'New project',
            href: '/portal/admin/website/projects/create',
            icon: Plus,
        },
        canManageClients && { label: 'Add client', href: '/portal/admin/clients', icon: UserPlus },
        canViewClients && { label: 'View inquiries', href: '/portal/admin/inquiries', icon: Inbox },
        canManageWebsite && { label: 'Add service', href: '/portal/admin/website/services', icon: Briefcase },
        canManageTeam && { label: 'Manage team', href: '/portal/admin/team', icon: UserCog },
    ].filter(Boolean) as { label: string; href: string; icon: typeof Plus }[];

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Overview</h1>
            <p className="mt-1 text-sm text-muted">The state of the agency, at a glance.</p>

            <section className="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                {overviewTiles.map((tile) => (
                    <Link
                        key={tile.label}
                        href={tile.href}
                        className="neu flex flex-col gap-2 rounded-[14px] p-4 transition-colors hover:bg-surface/60"
                    >
                        <div className="flex h-9 w-9 items-center justify-center rounded-full bg-accent/10">
                            <tile.icon size={16} className="text-accent" />
                        </div>
                        <span className="font-display text-2xl font-semibold tracking-tight">
                            {tile.value}
                        </span>
                        <span className="text-xs text-dim">{tile.label}</span>
                    </Link>
                ))}
            </section>

            {needsAttention.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Needs attention
                    </h2>
                    <div className="mt-3 flex flex-col gap-2">
                        {milestonesAwaitingApproval.map((milestone) => (
                            <Link
                                key={`m-${milestone.id}`}
                                href={`/portal/admin/projects/${milestone.project?.slug}`}
                                className="neu flex items-center justify-between gap-4 rounded-[14px] p-4 transition-colors hover:bg-surface/60"
                            >
                                <div className="flex items-center gap-3">
                                    <CheckCircle2 size={16} className="shrink-0 text-accent" />
                                    <div>
                                        <p className="text-sm font-medium text-ink">
                                            &ldquo;{milestone.title}&rdquo; awaits client approval
                                        </p>
                                        <p className="text-xs text-dim">{milestone.project?.name}</p>
                                    </div>
                                </div>
                                <ArrowRight size={14} className="shrink-0 text-dim" />
                            </Link>
                        ))}
                        {openRequests.slice(0, 4).map((request) => (
                            <Link
                                key={`r-${request.id}`}
                                href={`/portal/admin/requests/${request.id}`}
                                className="neu flex items-center justify-between gap-4 rounded-[14px] p-4 transition-colors hover:bg-surface/60"
                            >
                                <div className="flex items-center gap-3">
                                    <MessageSquare size={16} className="shrink-0 text-accent" />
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

            <section className="mt-8">
                <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">Inquiry pipeline</h2>
                <div className="neu mt-3 grid grid-cols-2 gap-px overflow-hidden rounded-[16px] bg-divider sm:grid-cols-3 lg:grid-cols-6">
                    {inquiryPipeline.map((stage) => (
                        <Link
                            key={stage.status}
                            href="/portal/admin/inquiries"
                            className="flex flex-col gap-2 bg-surface p-4 transition-colors hover:bg-canvas"
                        >
                            <span
                                className={`w-fit rounded-full px-2 py-0.5 text-[11px] font-medium ${INQUIRY_STATUS_STYLES[stage.status]}`}
                            >
                                {stage.label}
                            </span>
                            <span className="font-display text-xl font-semibold tracking-tight">
                                {stage.count}
                            </span>
                        </Link>
                    ))}
                </div>
            </section>

            <section className="mt-8">
                <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">Active projects</h2>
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

            {projectsRequiringAttention.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Projects requiring attention
                    </h2>
                    <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                        {projectsRequiringAttention.map((project) => (
                            <Link
                                key={project.id}
                                href={`/portal/admin/projects/${project.slug}`}
                                className="flex items-center justify-between gap-4 p-4 transition-colors hover:bg-canvas"
                            >
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium text-ink">{project.name}</p>
                                    <p className="mt-0.5 text-xs text-dim">{project.client?.name}</p>
                                </div>
                                <span className="shrink-0 rounded-full bg-accent/10 px-2 py-0.5 text-[11px] font-medium text-accent">
                                    {project.open_requests_count} open
                                </span>
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {upcomingMilestones.length > 0 && (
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

            {recentlyCompletedProjects.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Recently completed
                    </h2>
                    <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                        {recentlyCompletedProjects.map((project) => (
                            <Link
                                key={project.id}
                                href={`/portal/admin/website/projects/${project.slug}/edit`}
                                className="flex items-center justify-between gap-4 p-4 transition-colors hover:bg-canvas"
                            >
                                <div className="flex items-center gap-3">
                                    <Users size={16} className="shrink-0 text-emerald-500" />
                                    <p className="text-sm text-ink">{project.name}</p>
                                </div>
                                <span className="text-xs text-dim">{project.client?.name}</span>
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            {recentActivity.length > 0 && (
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

            {quickActions.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">Quick actions</h2>
                    <div className="mt-3 flex flex-wrap gap-3">
                        {quickActions.map((action) => {
                            const Icon = action.icon;

                            return (
                                <Link
                                    key={action.label}
                                    href={action.href}
                                    className="neu flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium text-ink transition-colors hover:bg-surface/60"
                                >
                                    <Icon size={15} className="text-accent" />
                                    {action.label}
                                </Link>
                            );
                        })}
                    </div>
                </section>
            )}
        </PortalLayout>
    );
}
