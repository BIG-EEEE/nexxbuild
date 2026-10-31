import { Link } from '@inertiajs/react';
import { AlertCircle, ArrowRight, Briefcase, CheckCircle2, FilePlus2, MessageSquare, ShoppingBag } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import {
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
    summary: string | null;
    milestones: ProjectMilestone[];
    requests: ProjectRequestItem[];
    activities: ProjectActivityItem[];
};

type Insights = {
    active_projects: number;
    milestones_complete: number;
    milestones_total: number;
    orders: number;
    project_submissions: number;
};

export default function ClientDashboard({
    projects,
    insights,
}: {
    projects: DashboardProject[];
    insights: Insights;
}) {
    if (projects.length === 0) {
        return (
            <PortalLayout>
                <h1 className="font-display text-2xl font-semibold tracking-tight">Welcome</h1>
                <div className="neu mt-8 max-w-lg rounded-[16px] p-8 text-center">
                    <p className="font-medium text-ink">Nothing here yet.</p>
                    <p className="mt-2 text-sm text-muted">
                        Once a project is set up for you, it&apos;ll appear here — with progress, files, and a
                        place to talk through anything you need.
                    </p>
                    <Button asChild className="mt-5">
                        <Link href="/start-a-project">
                            <FilePlus2 size={15} />
                            Start a project
                        </Link>
                    </Button>
                </div>
            </PortalLayout>
        );
    }

    const activeProjects = projects.filter((p) => !['completed', 'archived', 'cancelled'].includes(p.status));

    const needsAttention = projects.flatMap((project) => [
        ...project.milestones
            .filter((m) => m.requires_client_approval && m.status === 'review')
            .map((m) => ({ project, milestone: m })),
    ]);

    const awaitingRequests = projects.flatMap((project) =>
        project.requests.filter((r) => r.status === 'awaiting_client').map((r) => ({ project, request: r })),
    );

    const recentActivity = projects
        .flatMap((project) => project.activities.map((activity) => ({ project, activity })))
        .sort((a, b) => new Date(b.activity.created_at).getTime() - new Date(a.activity.created_at).getTime())
        .slice(0, 8);

    const insightTiles = [
        {
            label: 'Active projects',
            value: insights.active_projects,
            href: '/portal/projects',
            icon: Briefcase,
        },
        {
            label: 'Needs attention',
            value: needsAttention.length + awaitingRequests.length,
            href: '/portal/projects',
            icon: AlertCircle,
        },
        {
            label: 'Milestones complete',
            value: `${insights.milestones_complete}/${insights.milestones_total}`,
            href: '/portal/projects',
            icon: CheckCircle2,
        },
        { label: 'Orders', value: insights.orders, href: '/portal/orders', icon: ShoppingBag },
        {
            label: 'Project requests',
            value: insights.project_submissions,
            href: '/portal/project-submissions',
            icon: FilePlus2,
        },
    ];

    return (
        <PortalLayout>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">Your projects</h1>
                <Button asChild size="sm">
                    <Link href="/start-a-project">
                        <FilePlus2 size={15} />
                        Start a project
                    </Link>
                </Button>
            </div>

            <section className="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
                {insightTiles.map((tile) => (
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

            {(needsAttention.length > 0 || awaitingRequests.length > 0) && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Needs your attention
                    </h2>
                    <div className="mt-3 flex flex-col gap-2">
                        {needsAttention.map(({ project, milestone }) => (
                            <Link
                                key={`m-${milestone.id}`}
                                href={`/portal/projects/${project.slug}`}
                                className="neu flex items-center justify-between gap-4 rounded-[14px] p-4 transition-colors hover:bg-surface/60"
                            >
                                <div className="flex items-center gap-3">
                                    <CheckCircle2 size={16} className="shrink-0 text-accent" />
                                    <div>
                                        <p className="text-sm font-medium text-ink">
                                            &ldquo;{milestone.title}&rdquo; is ready for your review
                                        </p>
                                        <p className="text-xs text-dim">{project.name}</p>
                                    </div>
                                </div>
                                <ArrowRight size={14} className="shrink-0 text-dim" />
                            </Link>
                        ))}
                        {awaitingRequests.map(({ project, request }) => (
                            <Link
                                key={`r-${request.id}`}
                                href={`/portal/requests/${request.id}`}
                                className="neu flex items-center justify-between gap-4 rounded-[14px] p-4 transition-colors hover:bg-surface/60"
                            >
                                <div className="flex items-center gap-3">
                                    <MessageSquare size={16} className="shrink-0 text-accent" />
                                    <div>
                                        <p className="text-sm font-medium text-ink">
                                            We need info on &ldquo;{request.title}&rdquo;
                                        </p>
                                        <p className="text-xs text-dim">{project.name}</p>
                                    </div>
                                </div>
                                <ArrowRight size={14} className="shrink-0 text-dim" />
                            </Link>
                        ))}
                    </div>
                </section>
            )}

            <section className="mt-8">
                <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                    {activeProjects.length > 0 ? 'Active projects' : 'Projects'}
                </h2>
                <div className="mt-3 grid gap-4 sm:grid-cols-2">
                    {projects.map((project) => {
                        const completedMilestones = project.milestones.filter(
                            (m) => m.status === 'complete',
                        ).length;

                        return (
                            <Link
                                key={project.id}
                                href={`/portal/projects/${project.slug}`}
                                className="neu flex flex-col gap-3 rounded-[16px] p-6 transition-colors hover:bg-surface/60"
                            >
                                <div className="flex items-center justify-between gap-3">
                                    <p className="font-display font-semibold tracking-tight text-ink">
                                        {project.name}
                                    </p>
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${PROJECT_STATUS_STYLES[project.status]}`}
                                    >
                                        {PROJECT_STATUS_LABELS[project.status]}
                                    </span>
                                </div>
                                {project.summary && <p className="text-sm text-muted">{project.summary}</p>}
                                {project.milestones.length > 0 && (
                                    <p className="text-xs text-dim">
                                        {completedMilestones} of {project.milestones.length} milestones
                                        complete
                                    </p>
                                )}
                            </Link>
                        );
                    })}
                </div>
            </section>

            {recentActivity.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Recent activity
                    </h2>
                    <div className="neu mt-3 flex flex-col divide-y divide-divider rounded-[16px]">
                        {recentActivity.map(({ project, activity }) => (
                            <div key={activity.id} className="flex items-center justify-between gap-4 p-4">
                                <p className="text-sm text-ink">
                                    {activity.description}
                                    <span className="ml-2 text-dim">— {project.name}</span>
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
