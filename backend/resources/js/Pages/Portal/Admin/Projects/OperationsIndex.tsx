import { Link } from '@inertiajs/react';
import PortalLayout from '@/Layouts/PortalLayout';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { type Project } from '@/types/models';

/**
 * The M10 operational "Projects" list — every project a manage-all-
 * projects holder is responsible for, each row linking into the M9
 * workspace (never the case-study editor). Distinct from Content →
 * Portfolio, which manages public case-study content instead.
 */
export default function ProjectsOperationsIndex({ projects }: { projects: Project[] }) {
    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Projects</h1>
            <p className="mt-1 text-sm text-muted">
                Every project&apos;s operational status — milestones, requests, team and activity live in each
                one&apos;s workspace.
            </p>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {projects.length === 0 && (
                    <p className="p-6 text-sm text-muted">No projects yet — create one from Portfolio.</p>
                )}
                {projects.map((project) => (
                    <Link
                        key={project.id}
                        href={`/portal/admin/projects/${project.slug}`}
                        className="flex flex-col gap-3 p-5 transition-colors hover:bg-canvas sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div className="min-w-0">
                            <p className="truncate font-medium text-ink">{project.name}</p>
                            <p className="mt-0.5 text-sm text-muted">
                                {project.client?.name ?? 'No client'}
                                {project.assignments && project.assignments.length > 0 && (
                                    <span className="text-dim">
                                        {' '}
                                        ·{' '}
                                        {project.assignments
                                            .map((a) => a.user?.name)
                                            .filter(Boolean)
                                            .join(', ')}
                                    </span>
                                )}
                            </p>
                        </div>
                        <div className="flex shrink-0 items-center gap-3">
                            {Boolean(project.open_requests_count) && (
                                <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] font-medium text-accent">
                                    {project.open_requests_count} open
                                </span>
                            )}
                            <span className="text-xs text-dim">
                                {project.milestones_count ?? 0} milestones
                            </span>
                            <span
                                className={`rounded-full px-2.5 py-1 text-xs font-medium ${PROJECT_STATUS_STYLES[project.status]}`}
                            >
                                {PROJECT_STATUS_LABELS[project.status]}
                            </span>
                        </div>
                    </Link>
                ))}
            </div>
        </PortalLayout>
    );
}
