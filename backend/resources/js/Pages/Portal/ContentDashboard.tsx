import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, ChevronRight, CircleDashed } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';

type Counts = Record<string, number>;

type Props = {
    stats: {
        services: { published: number; draft: number; archived: number };
        projects: { live: number; heldBack: number };
        technologies: { active: number; hidden: number };
        faqs: { published: number; draft: number };
        testimonials: { published: number; draft: number };
    };
    heldBack: { slug: string; name: string; reasons: string[] }[];
    recent: { type: string; name: string; state: string; href: string; at: string | null }[];
    publishing: {
        configured: boolean;
        events: {
            status: 'sent' | 'failed' | 'skipped';
            tags: string[];
            subject: string;
            httpStatus: number | null;
            error: string | null;
            at: string | null;
        }[];
    };
    signInEmailReady: boolean;
};

const when = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleString(undefined, {
              day: 'numeric',
              month: 'short',
              hour: '2-digit',
              minute: '2-digit',
          })
        : '';

function StatCard({
    label,
    value,
    detail,
    href,
}: {
    label: string;
    value: number;
    detail: string;
    href: string;
}) {
    return (
        <Link
            href={href}
            className="neu group flex flex-col rounded-[16px] p-5 transition-colors hover:border-accent focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
        >
            <span className="text-sm font-medium text-muted">{label}</span>
            <span className="mt-2 font-display text-4xl font-semibold tracking-tight text-ink">{value}</span>
            <span className="mt-1 text-xs text-dim">{detail}</span>
            <span className="mt-4 inline-flex items-center gap-1 text-xs font-medium text-accent">
                Manage
                <ChevronRight
                    size={14}
                    className="transition-transform group-hover:translate-x-0.5 motion-reduce:transition-none"
                />
            </span>
        </Link>
    );
}

const parts = (counts: Counts, labels: Record<string, string>) =>
    Object.entries(labels)
        .filter(([key]) => counts[key] > 0)
        .map(([key, label]) => `${counts[key]} ${label}`)
        .join(' · ') || 'None yet';

export default function ContentDashboard({ stats, heldBack, recent, publishing, signInEmailReady }: Props) {
    const failed = publishing.events.find((e) => e.status === 'failed');

    return (
        <PortalLayout>
            <Head title="Dashboard" />

            <h1 className="font-display text-2xl font-semibold tracking-tight">Dashboard</h1>
            <p className="mt-1 text-sm text-muted">What is on the NexxBuild website, and what is waiting.</p>

            {!signInEmailReady && (
                <div
                    role="alert"
                    className="mt-6 flex gap-3 rounded-[16px] border border-divider bg-surface p-4 text-sm"
                >
                    <AlertTriangle size={18} className="mt-0.5 shrink-0 text-amber-500" aria-hidden="true" />
                    <p className="text-muted">
                        <span className="font-medium text-ink">Sign-in email is not set up.</span> Every
                        sign-in sends a code by email, and this server is not configured to send email, so no
                        one new can sign in. Set the mail settings in the server&apos;s environment file, then
                        check{' '}
                        <Link
                            href="/portal/admin/communications"
                            className="text-accent underline underline-offset-2"
                        >
                            Sign-in email
                        </Link>
                        .
                    </p>
                </div>
            )}

            <section aria-label="Content" className="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <StatCard
                    label="Services"
                    value={stats.services.published}
                    detail={
                        stats.services.draft + stats.services.archived > 0
                            ? parts(stats.services, { draft: 'draft', archived: 'archived' })
                            : 'None hidden'
                    }
                    href="/portal/admin/website/services"
                />
                <StatCard
                    label="Projects on the website"
                    value={stats.projects.live}
                    detail={`${stats.projects.heldBack} held back`}
                    href="/portal/admin/website/projects"
                />
                <StatCard
                    label="Technologies"
                    value={stats.technologies.active}
                    detail={stats.technologies.hidden ? `${stats.technologies.hidden} hidden` : 'None hidden'}
                    href="/portal/admin/website/technologies"
                />
                <StatCard
                    label="FAQs"
                    value={stats.faqs.published}
                    detail={stats.faqs.draft ? `${stats.faqs.draft} draft` : 'No drafts'}
                    href="/portal/admin/website/faqs"
                />
                <StatCard
                    label="Testimonials"
                    value={stats.testimonials.published}
                    detail={stats.testimonials.draft ? `${stats.testimonials.draft} draft` : 'No drafts'}
                    href="/portal/admin/website/testimonials"
                />
            </section>

            <div className="mt-8 grid gap-6 lg:grid-cols-2">
                <section aria-labelledby="held-title" className="neu rounded-[16px] p-5">
                    <h2 id="held-title" className="font-display text-lg font-semibold tracking-tight">
                        Held back from the website
                    </h2>
                    <p className="mt-1 text-xs text-dim">
                        Projects stay here until someone records who approved showing them. Nothing uncertain
                        is published.
                    </p>
                    {heldBack.length === 0 ? (
                        <p className="mt-4 flex items-center gap-2 text-sm text-muted">
                            <CheckCircle2 size={16} className="text-emerald-500" aria-hidden="true" />
                            Nothing is held back.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-divider">
                            {heldBack.map((project) => (
                                <li key={project.slug}>
                                    <Link
                                        href={`/portal/admin/website/projects/${project.slug}/edit`}
                                        className="flex items-start justify-between gap-3 py-3 hover:text-accent focus-visible:outline-2 focus-visible:outline-accent"
                                    >
                                        <span>
                                            <span className="block text-sm font-medium text-ink">
                                                {project.name}
                                            </span>
                                            <span className="block text-xs text-dim">
                                                {project.reasons.join(' · ')}
                                            </span>
                                        </span>
                                        <ChevronRight
                                            size={16}
                                            className="mt-0.5 shrink-0 text-dim"
                                            aria-hidden="true"
                                        />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section aria-labelledby="pub-title" className="neu rounded-[16px] p-5">
                    <h2 id="pub-title" className="font-display text-lg font-semibold tracking-tight">
                        Publishing to the website
                    </h2>
                    <p className="mt-1 text-xs text-dim">
                        Saving content tells the website to refresh.{' '}
                        {publishing.configured
                            ? 'The link is set up.'
                            : 'The link is not set up yet, so the website refreshes on its own schedule (about every 10 minutes).'}
                    </p>
                    {failed && (
                        <p role="alert" className="mt-3 text-sm text-red-500">
                            The last attempt failed{failed.httpStatus ? ` (HTTP ${failed.httpStatus})` : ''}.
                            Your changes are saved; the website will catch up on its own.
                        </p>
                    )}
                    {publishing.events.length === 0 ? (
                        <p className="mt-4 flex items-center gap-2 text-sm text-muted">
                            <CircleDashed size={16} aria-hidden="true" />
                            No refresh requests yet.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-divider text-sm">
                            {publishing.events.map((event, i) => (
                                <li key={i} className="flex items-center justify-between gap-3 py-2.5">
                                    <span className="min-w-0 truncate text-muted">
                                        {event.subject || event.tags.join(', ')}
                                    </span>
                                    <span className="flex shrink-0 items-center gap-3">
                                        <span
                                            className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${
                                                event.status === 'sent'
                                                    ? 'bg-emerald-500/10 text-emerald-500'
                                                    : 'bg-red-500/10 text-red-500'
                                            }`}
                                        >
                                            {event.status === 'sent' ? 'Sent' : 'Failed'}
                                        </span>
                                        <span className="text-xs text-dim">{when(event.at)}</span>
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>

            <section aria-labelledby="recent-title" className="neu mt-6 rounded-[16px] p-5">
                <h2 id="recent-title" className="font-display text-lg font-semibold tracking-tight">
                    Recently updated
                </h2>
                {recent.length === 0 ? (
                    <p className="mt-4 text-sm text-muted">
                        No content yet. Add a service or import the verified content (see the setup guide).
                    </p>
                ) : (
                    <ul className="mt-4 divide-y divide-divider">
                        {recent.map((item) => (
                            <li key={`${item.type}-${item.href}`}>
                                <Link
                                    href={item.href}
                                    className="flex items-center justify-between gap-3 py-3 hover:text-accent focus-visible:outline-2 focus-visible:outline-accent"
                                >
                                    <span className="min-w-0">
                                        <span className="block truncate text-sm font-medium text-ink">
                                            {item.name}
                                        </span>
                                        <span className="block text-xs text-dim">
                                            {item.type} · {item.state}
                                        </span>
                                    </span>
                                    <span className="shrink-0 text-xs text-dim">{when(item.at)}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            <p className="mt-6 text-xs text-dim">
                Enquiry statistics will appear here when the enquiry form is built.
            </p>
        </PortalLayout>
    );
}
