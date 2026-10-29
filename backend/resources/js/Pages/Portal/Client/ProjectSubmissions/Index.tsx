import { Link } from '@inertiajs/react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';

interface SubmissionRow {
    id: number;
    form_name: string;
    project_name: string | null;
    project_type: string | null;
    status: string;
    converted_project_id: number | null;
    created_at: string;
}

const STATUS_LABELS: Record<string, string> = {
    new: 'Submitted',
    in_review: 'Under Review',
    needs_info: 'Needs More Info',
    processed: 'Approved',
    converted: 'Converted to Project',
    archived: 'Archived',
};

const STATUS_STYLES: Record<string, string> = {
    new: 'bg-blue-500/10 text-blue-600',
    in_review: 'bg-amber-500/10 text-amber-600',
    needs_info: 'bg-orange-500/10 text-orange-600',
    processed: 'bg-emerald-500/10 text-emerald-600',
    converted: 'bg-accent/10 text-accent',
    archived: 'bg-dim/10 text-dim',
};

export default function ProjectSubmissionsIndex({ submissions }: { submissions: SubmissionRow[] }) {
    return (
        <PortalLayout>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Project Requests</h1>
                    <p className="mt-1 text-sm text-muted">Everything you&apos;ve submitted to start a new project.</p>
                </div>
                <Button asChild size="sm">
                    <Link href="/start-a-project">Start a new project</Link>
                </Button>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {submissions.length === 0 && (
                    <p className="p-6 text-sm text-muted">
                        Nothing yet —{' '}
                        <Link href="/start-a-project" className="font-medium text-accent hover:underline">
                            start a project
                        </Link>{' '}
                        when you&apos;re ready.
                    </p>
                )}
                {submissions.map((submission) => (
                    <Link
                        key={submission.id}
                        href={`/portal/project-submissions/${submission.id}`}
                        className="flex items-center justify-between gap-4 p-5 transition-colors hover:bg-canvas"
                    >
                        <div className="min-w-0">
                            <p className="truncate font-medium text-ink">{submission.project_name ?? submission.form_name}</p>
                            <p className="mt-0.5 truncate text-sm text-dim">
                                {submission.project_type ?? 'Project request'} · {new Date(submission.created_at).toLocaleDateString()}
                            </p>
                        </div>
                        <span
                            className={`shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium ${
                                STATUS_STYLES[submission.status] ?? 'bg-dim/10 text-dim'
                            }`}
                        >
                            {STATUS_LABELS[submission.status] ?? submission.status}
                        </span>
                    </Link>
                ))}
            </div>
        </PortalLayout>
    );
}
