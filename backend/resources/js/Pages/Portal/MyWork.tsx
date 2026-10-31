import { Link } from '@inertiajs/react';
import PortalLayout from '@/Layouts/PortalLayout';
import { MILESTONE_STATUS_LABELS, MILESTONE_STATUS_STYLES } from '@/lib/milestoneStatus';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { REQUEST_STATUS_LABELS, REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import {
    type Project,
    type ProjectActivityItem,
    type ProjectMilestone,
    type ProjectRequestItem,
} from '@/types/models';

/**
 * "What is assigned to me?" (M9 §6) — the Developer role's front door.
 * Every section is scoped to the signed-in user's own project
 * assignments; nothing here is manufactured, and an empty roster gets an
 * honest empty state rather than a wall of zeroed-out cards.
 */
export default function MyWork({
    projects,
    activeMilestones,
    requests,
    activity,
}: {
    projects: Project[];
    activeMilestones: ProjectMilestone[];
    requests: ProjectRequestItem[];
    activity: ProjectActivityItem[];
}) {
    if (projects.length === 0) {
        return (
            <PortalLayout>
                <h1 className="font-display text-2xl font-semibold tracking-tight">My work</h1>
                <div className="neu mt-8 max-w-lg rounded-[16px] p-8 text-center">
                    <p className="font-medium text-ink">Nothing assigned yet.</p>
                    <p className="mt-2 text-sm text-muted">
                        Once you&apos;re added to a project team, it&apos;ll show up here with its milestones,
                        requests, and activity.
                    </p>
                </div>
            </PortalLayout>
        );
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">My work</h1>

            <section className="mt-8">
                <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">Assigned projects</h2>
                <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {projects.map((project) => (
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
                            {project.client && <p className="text-sm text-muted">{project.client.name}</p>}
                            <p className="text-xs text-dim">
                                {project.milestones_count ?? 0}{' '}
                                {(project.milestones_count ?? 0) === 1 ? 'milestone' : 'milestones'} ·{' '}
                                {project.requests_count ?? 0}{' '}
                                {(project.requests_count ?? 0) === 1 ? 'request' : 'requests'}
                            </p>
                        </Link>
                    ))}
                </div>
            </section>

            {activeMilestones.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Active milestones
                    </h2>
                    <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                        {activeMilestones.map((milestone) => (
                            <div key={milestone.id} className="flex items-center justify-between gap-4 p-4">
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium text-ink">{milestone.title}</p>
                                    <p className="mt-0.5 text-xs text-dim">
                                        {milestone.project?.name}
                                        {milestone.due_date && ` · Due ${milestone.due_date}`}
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

            {requests.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Requests needing action
                    </h2>
                    <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                        {requests.map((request) => (
                            <Link
                                key={request.id}
                                href={`/portal/admin/requests/${request.id}`}
                                className="flex items-center justify-between gap-4 p-4 transition-colors hover:bg-canvas"
                            >
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium text-ink">{request.title}</p>
                                    <p className="mt-0.5 text-xs text-dim">{request.project?.name}</p>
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

            {activity.length > 0 && (
                <section className="mt-8">
                    <h2 className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Recent activity
                    </h2>
                    <div className="neu mt-3 flex flex-col divide-y divide-divider rounded-[16px]">
                        {activity.map((item) => (
                            <div key={item.id} className="flex items-center justify-between gap-4 p-4">
                                <p className="text-sm text-ink">
                                    {item.description}
                                    {item.project && (
                                        <span className="ml-2 text-dim">— {item.project.name}</span>
                                    )}
                                </p>
                                <span className="shrink-0 text-xs text-dim">
                                    {new Date(item.created_at).toLocaleDateString()}
                                </span>
                            </div>
                        ))}
                    </div>
                </section>
            )}
        </PortalLayout>
    );
}
