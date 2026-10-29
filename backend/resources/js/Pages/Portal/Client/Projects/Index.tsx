import { Link } from '@inertiajs/react';
import PortalLayout from '@/Layouts/PortalLayout';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { type ProjectStatus } from '@/types/models';

type ClientProject = {
    id: number;
    slug: string;
    name: string;
    status: ProjectStatus;
    summary: string | null;
    start_date: string | null;
    end_date: string | null;
};

export default function ClientProjectsIndex({ projects }: { projects: ClientProject[] }) {
    const active = projects.filter((p) => !['completed', 'archived', 'cancelled'].includes(p.status));
    const done = projects.filter((p) => ['completed', 'archived', 'cancelled'].includes(p.status));

    function ProjectRow({ project }: { project: ClientProject }) {
        return (
            <Link
                href={`/portal/projects/${project.slug}`}
                className="flex items-center justify-between gap-4 p-5 transition-colors hover:bg-canvas"
            >
                <div>
                    <p className="font-medium text-ink">{project.name}</p>
                    {project.summary && <p className="mt-0.5 text-sm text-muted">{project.summary}</p>}
                </div>
                <span
                    className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ${PROJECT_STATUS_STYLES[project.status]}`}
                >
                    {PROJECT_STATUS_LABELS[project.status]}
                </span>
            </Link>
        );
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Projects</h1>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {projects.length === 0 && (
                    <p className="p-6 text-sm text-muted">
                        Nothing here yet — your projects will appear once we get started.
                    </p>
                )}
                {active.map((project) => (
                    <ProjectRow key={project.id} project={project} />
                ))}
            </div>

            {done.length > 0 && (
                <details className="group mt-6">
                    <summary className="inline-flex cursor-pointer list-none items-center gap-1.5 text-sm font-medium text-muted marker:content-none [&::-webkit-details-marker]:hidden hover:text-ink">
                        {done.length} completed
                    </summary>
                    <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                        {done.map((project) => (
                            <ProjectRow key={project.id} project={project} />
                        ))}
                    </div>
                </details>
            )}
        </PortalLayout>
    );
}
