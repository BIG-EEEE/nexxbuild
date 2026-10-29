import { Link, router, usePage } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import { type Project } from '@/types/models';

type AdminProject = Project & {
    client: { id: number; name: string } | null;
    media_count: number;
    sections_count: number;
    testimonials_count: number;
    permission_recorded_at?: string | null;
};

export default function ProjectsIndex({ projects }: { projects: AdminProject[] }) {
    const { headless, frontendUrl } = usePage<{ headless?: boolean; frontendUrl?: string }>().props;

    // NexxBuild: a project is on the website only when it is public, dated AND its publication
    // permission is recorded. KMD's own screen only looked at the first two.
    const isLive = (p: AdminProject) =>
        Boolean(p.is_public && p.published_at && (!headless || p.permission_recorded_at));
    const heldBackReason = (p: AdminProject) =>
        !p.permission_recorded_at ? 'Permission not recorded' : !p.is_public ? 'Not public' : 'Not dated';

    function destroy(project: AdminProject) {
        if (!confirm(`Delete "${project.name}"? This cannot be undone.`)) return;
        router.delete(`/portal/admin/website/projects/${project.slug}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Projects</h1>
                    <p className="mt-1 text-sm text-muted">
                        {projects.length} project{projects.length === 1 ? '' : 's'}.{' '}
                        {headless
                            ? 'A project is on the website only when it is public, dated and its publication permission is recorded.'
                            : 'Publish one to show it on /work.'}
                    </p>
                </div>
                <Button asChild size="sm">
                    <Link href="/portal/admin/website/projects/create">
                        <Plus size={16} />
                        New project
                    </Link>
                </Button>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {projects.length === 0 && <p className="p-6 text-sm text-muted">No projects yet.</p>}
                {projects.map((project) => (
                    <div
                        key={project.id}
                        role="button"
                        tabIndex={0}
                        onClick={() => router.visit(`/portal/admin/website/projects/${project.slug}/edit`)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                router.visit(`/portal/admin/website/projects/${project.slug}/edit`);
                            }
                        }}
                        className="flex cursor-pointer flex-col gap-3 p-5 transition-colors hover:bg-canvas sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div className="flex items-center gap-4">
                            <span className="font-mono text-xs text-dim">
                                {String(project.order).padStart(2, '0')}
                            </span>
                            <div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Link
                                        href={`/portal/admin/website/projects/${project.slug}/edit`}
                                        onClick={(e) => e.stopPropagation()}
                                        className="font-semibold tracking-tight hover:text-accent"
                                    >
                                        {project.name}
                                    </Link>
                                    {project.is_featured && (
                                        <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] font-medium text-accent">
                                            Featured
                                        </span>
                                    )}
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${PROJECT_STATUS_STYLES[project.status]}`}
                                    >
                                        {PROJECT_STATUS_LABELS[project.status]}
                                    </span>
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${
                                            isLive(project)
                                                ? 'bg-emerald-500/10 text-emerald-500'
                                                : 'bg-dim/10 text-dim'
                                        }`}
                                    >
                                        {isLive(project)
                                            ? headless
                                                ? 'On the website'
                                                : 'Public'
                                            : headless
                                              ? `Held back: ${heldBackReason(project)}`
                                              : 'Private'}
                                    </span>
                                </div>
                                <p className="mt-0.5 text-sm text-muted">
                                    {project.client?.name ?? 'No client'} · {project.media_count} media ·{' '}
                                    {project.sections_count} sections · {project.testimonials_count}{' '}
                                    testimonials
                                </p>
                            </div>
                        </div>
                        <div className="flex items-center gap-3">
                            {isLive(project) && (
                                <a
                                    href={`${headless ? (frontendUrl ?? '') : ''}/work/${project.slug}`}
                                    target={headless ? '_blank' : undefined}
                                    rel={headless ? 'noreferrer' : undefined}
                                    onClick={(e) => e.stopPropagation()}
                                    className="text-sm text-muted hover:text-ink"
                                >
                                    View
                                </a>
                            )}
                            <Link
                                href={`/portal/admin/website/projects/${project.slug}/edit`}
                                onClick={(e) => e.stopPropagation()}
                                className="text-sm text-muted hover:text-ink"
                            >
                                Edit
                            </Link>
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    destroy(project);
                                }}
                                className="inline-flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Delete ${project.name}`}
                            >
                                <Trash2 size={15} />
                            </button>
                        </div>
                    </div>
                ))}
            </div>
        </PortalLayout>
    );
}
