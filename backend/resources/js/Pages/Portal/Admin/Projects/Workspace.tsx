import { Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { ActivityFeed } from '@/Pages/Portal/Admin/Projects/ActivityFeed';
import { FilesManager } from '@/Pages/Portal/Admin/Projects/FilesManager';
import { MilestoneManager } from '@/Pages/Portal/Admin/Projects/MilestoneManager';
import { TeamManager } from '@/Pages/Portal/Admin/Projects/TeamManager';
import { MILESTONE_STATUS_LABELS, MILESTONE_STATUS_STYLES } from '@/lib/milestoneStatus';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { REQUEST_STATUS_LABELS, REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import { type MilestoneStatus, type Project } from '@/types/models';

/**
 * The M9 §10 operational hub for a single project — overview, team,
 * milestones, requests, files, activity. Reachable by anyone
 * `ProjectPolicy::viewOperations` allows: `manage-all-projects` holders,
 * or a Developer assigned to this specific project. Never touches
 * case-study content (story/media/sections/testimonials/SEO/publishing) —
 * that stays in the manage-website-gated CMS editor, linked from Overview.
 */
export default function ProjectWorkspace({
    project,
    canManage,
    canManageWebsite,
    staff,
}: {
    project: Project;
    canManage: boolean;
    canManageWebsite: boolean;
    staff: { id: number; name: string }[];
}) {
    const milestones = project.milestones ?? [];
    const requests = project.requests ?? [];

    function updateMilestoneStatus(milestoneId: number, status: MilestoneStatus) {
        router.patch(
            `/portal/admin/projects/${project.slug}/milestones/${milestoneId}/status`,
            { status },
            { preserveScroll: true },
        );
    }

    return (
        <PortalLayout>
            <Link
                href={canManage ? '/portal/admin/website/projects' : '/portal/my-work'}
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                {canManage ? 'All projects' : 'My work'}
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="font-display text-2xl font-semibold tracking-tight">{project.name}</h1>
                        <span
                            className={`rounded-full px-2.5 py-1 text-xs font-medium ${PROJECT_STATUS_STYLES[project.status]}`}
                        >
                            {PROJECT_STATUS_LABELS[project.status]}
                        </span>
                    </div>
                    {project.client && (
                        <Link
                            href={`/portal/admin/clients/${project.client.id}`}
                            className="mt-1 inline-block text-sm text-muted hover:text-ink"
                        >
                            {project.client.name}
                        </Link>
                    )}
                </div>
                {canManageWebsite && (
                    <Link
                        href={`/portal/admin/website/projects/${project.slug}/edit`}
                        className="text-sm text-muted hover:text-ink"
                    >
                        Edit case study →
                    </Link>
                )}
            </div>

            <div className="mt-8">
                <Tabs defaultValue="overview">
                    <TabsList>
                        <TabsTrigger value="overview">Overview</TabsTrigger>
                        <TabsTrigger value="team">Team</TabsTrigger>
                        <TabsTrigger value="milestones">Milestones</TabsTrigger>
                        <TabsTrigger value="requests">Requests</TabsTrigger>
                        <TabsTrigger value="files">Files</TabsTrigger>
                        <TabsTrigger value="activity">Activity</TabsTrigger>
                    </TabsList>

                    <TabsContent value="overview" className="neu mx-auto max-w-2xl rounded-[16px] p-7">
                        <dl className="grid gap-5 sm:grid-cols-2">
                            <div>
                                <dt className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    Client
                                </dt>
                                <dd className="mt-1 text-sm text-ink">{project.client?.name ?? '—'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    Status
                                </dt>
                                <dd className="mt-1 text-sm text-ink">
                                    {PROJECT_STATUS_LABELS[project.status]}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    Start date
                                </dt>
                                <dd className="mt-1 text-sm text-ink">{project.start_date ?? '—'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    End date
                                </dt>
                                <dd className="mt-1 text-sm text-ink">{project.end_date ?? '—'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    Public case study
                                </dt>
                                <dd className="mt-1 text-sm text-ink">
                                    {project.is_public && project.published_at
                                        ? 'Published'
                                        : 'Not published'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold uppercase tracking-wider text-dim">
                                    Team size
                                </dt>
                                <dd className="mt-1 text-sm text-ink">
                                    {(project.assignments ?? []).length}
                                </dd>
                            </div>
                        </dl>
                        {project.summary && (
                            <p className="mt-6 border-t border-divider pt-5 text-sm text-muted">
                                {project.summary}
                            </p>
                        )}
                    </TabsContent>

                    <TabsContent value="team">
                        <TeamManager
                            projectSlug={project.slug}
                            assignments={project.assignments ?? []}
                            staff={staff}
                            canManage={canManage}
                        />
                    </TabsContent>

                    <TabsContent value="milestones">
                        {canManage ? (
                            <MilestoneManager projectSlug={project.slug} milestones={milestones} />
                        ) : (
                            <div className="neu divide-y divide-divider rounded-[16px]">
                                {milestones.length === 0 && (
                                    <p className="p-5 text-sm text-muted">No milestones yet.</p>
                                )}
                                {milestones.map((milestone) => (
                                    <div
                                        key={milestone.id}
                                        className="flex items-center justify-between gap-4 p-5"
                                    >
                                        <div className="min-w-0">
                                            <p className="font-medium text-ink">{milestone.title}</p>
                                            {milestone.description && (
                                                <p className="mt-1 text-sm text-muted">
                                                    {milestone.description}
                                                </p>
                                            )}
                                        </div>
                                        <select
                                            aria-label={`Status for ${milestone.title}`}
                                            className={`shrink-0 rounded-full border-0 px-2.5 py-1 text-xs font-medium ${MILESTONE_STATUS_STYLES[milestone.status]}`}
                                            value={milestone.status}
                                            onChange={(e) =>
                                                updateMilestoneStatus(
                                                    milestone.id,
                                                    e.target.value as MilestoneStatus,
                                                )
                                            }
                                        >
                                            {Object.entries(MILESTONE_STATUS_LABELS).map(([value, label]) => (
                                                <option key={value} value={value}>
                                                    {label}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                ))}
                            </div>
                        )}
                    </TabsContent>

                    <TabsContent value="requests">
                        <div className="neu divide-y divide-divider rounded-[16px]">
                            {requests.length === 0 && (
                                <p className="p-5 text-sm text-muted">No requests on this project yet.</p>
                            )}
                            {requests.map((request) => (
                                <Link
                                    key={request.id}
                                    href={`/portal/admin/requests/${request.id}`}
                                    className="flex items-center justify-between gap-4 p-5 transition-colors hover:bg-canvas"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium text-ink">{request.title}</p>
                                        <p className="mt-0.5 text-sm text-dim">
                                            {request.requester?.name ?? 'Unknown'}
                                            {request.assignee && ` · Assigned to ${request.assignee.name}`}
                                        </p>
                                    </div>
                                    <span
                                        className={`shrink-0 rounded-full px-2.5 py-1 text-xs font-medium ${REQUEST_STATUS_STYLES[request.status]}`}
                                    >
                                        {REQUEST_STATUS_LABELS[request.status]}
                                    </span>
                                </Link>
                            ))}
                        </div>
                    </TabsContent>

                    <TabsContent value="files">
                        <FilesManager
                            projectSlug={project.slug}
                            files={project.files ?? []}
                            canDelete={canManage}
                        />
                    </TabsContent>

                    <TabsContent value="activity">
                        <ActivityFeed activities={project.activities ?? []} />
                    </TabsContent>
                </Tabs>
            </div>
        </PortalLayout>
    );
}
