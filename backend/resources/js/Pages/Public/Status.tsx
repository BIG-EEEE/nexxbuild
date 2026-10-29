import { Head, Link } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, ExternalLink, XCircle } from 'lucide-react';
import { StatusHistoryBar } from '@/components/status/StatusHistoryBar';

type UptimeWindow = {
    percentage: number | null;
    checked_minutes: number;
    total_minutes: number;
    monitoring_started: boolean;
};

type ServiceStatus = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    status: 'operational' | 'degraded' | 'outage';
    monitoring_started_on: string;
    uptime: { '24h': UptimeWindow; '7d': UptimeWindow; '30d': UptimeWindow; '90d': UptimeWindow };
    history: { date: string; status: string }[];
};

type IncidentUpdate = { id: number; status: string; message: string; created_at: string };
type IncidentItem = {
    id: number;
    title: string;
    status: string;
    description: string | null;
    started_at: string;
    resolved_at: string | null;
    services: { id: number; name: string; slug: string }[];
    updates: IncidentUpdate[];
};

const OVERALL_ICON = { operational: CheckCircle2, degraded: AlertCircle, outage: XCircle } as const;
const OVERALL_CLASSES = {
    operational: 'border-emerald-500/25 bg-emerald-500/[0.06] text-emerald-700 dark:text-emerald-300',
    degraded: 'border-amber-500/25 bg-amber-500/[0.06] text-amber-700 dark:text-amber-300',
    outage: 'border-red-500/25 bg-red-500/[0.06] text-red-700 dark:text-red-300',
} as const;

const SERVICE_BADGE = {
    operational: {
        label: 'Operational',
        classes: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    },
    degraded: { label: 'Degraded', classes: 'bg-amber-500/10 text-amber-700 dark:text-amber-300' },
    outage: { label: 'Outage', classes: 'bg-red-500/10 text-red-700 dark:text-red-300' },
} as const;

function formatUptime(window: UptimeWindow): string {
    if (window.percentage === null) return '—';

    return `${window.percentage.toFixed(window.percentage === 100 ? 0 : 3)}%`;
}

function formatDate(value: string): string {
    return new Date(value).toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' });
}

export default function Status({
    seo,
    overall,
    services,
    activeIncidents,
    recentIncidents,
    docsUrl,
    support,
    brandName,
}: {
    seo: { title: string; description: string; path: string; robots: string };
    overall: { status: 'operational' | 'degraded' | 'outage'; label: string; checked_at: string | null };
    services: ServiceStatus[];
    activeIncidents: IncidentItem[];
    recentIncidents: IncidentItem[];
    docsUrl: string | null;
    support: { title: string | null; description: string | null; link: string | null };
    brandName: string;
}) {
    const OverallIcon = OVERALL_ICON[overall.status];

    return (
        <div className="min-h-screen bg-canvas text-ink">
            <Head title={seo.title}>
                <meta name="description" content={seo.description} />
                <meta name="robots" content={seo.robots} />
                <link
                    rel="canonical"
                    href={`${typeof window !== 'undefined' ? window.location.origin : ''}${seo.path}`}
                />
            </Head>

            <header className="border-b border-divider">
                <div className="mx-auto flex max-w-3xl items-center justify-between px-5 py-5 sm:px-6">
                    <span className="font-display text-base font-semibold tracking-tight">{brandName}</span>
                    <nav className="flex items-center gap-2">
                        {docsUrl && (
                            <a
                                href={docsUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-full border border-divider px-4 py-2 text-sm font-medium text-ink hover:bg-surface"
                            >
                                Docs
                                <ExternalLink size={12} />
                            </a>
                        )}
                        <Link
                            href="/portal"
                            className="rounded-full bg-accent px-4 py-2 text-sm font-medium text-accent-ink"
                        >
                            Portal
                        </Link>
                    </nav>
                </div>
            </header>

            <main className="mx-auto max-w-3xl px-5 py-10 sm:px-6">
                <div
                    className={`flex items-center gap-3 rounded-[16px] border p-5 ${OVERALL_CLASSES[overall.status]}`}
                >
                    <OverallIcon size={22} className="shrink-0" />
                    <div>
                        <p className="font-display text-lg font-semibold tracking-tight">{overall.label}</p>
                        <p className="text-xs opacity-80">
                            {overall.checked_at
                                ? `Checked ${new Date(overall.checked_at).toLocaleString()}`
                                : 'No health checks recorded yet.'}
                        </p>
                    </div>
                </div>

                {activeIncidents.length > 0 && (
                    <section className="mt-8">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Active incidents
                        </p>
                        <div className="mt-3 flex flex-col gap-3">
                            {activeIncidents.map((incident) => (
                                <IncidentCard key={incident.id} incident={incident} />
                            ))}
                        </div>
                    </section>
                )}

                {services.length > 0 && (
                    <section className="mt-10">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Services</p>
                        <div className="mt-3 flex flex-col divide-y divide-divider rounded-[16px] border border-divider">
                            {services.map((service) => {
                                const badge = SERVICE_BADGE[service.status];

                                return (
                                    <div key={service.id} className="p-5">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="flex items-center gap-2.5">
                                                <span
                                                    className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${badge.classes}`}
                                                >
                                                    {badge.label}
                                                </span>
                                                <span className="font-medium text-ink">{service.name}</span>
                                            </div>
                                            <span className="text-sm font-medium text-ink">
                                                {formatUptime(service.uptime['90d'])} uptime
                                            </span>
                                        </div>
                                        {service.description && (
                                            <p className="mt-1.5 text-sm text-muted">{service.description}</p>
                                        )}
                                        <p className="mt-1 text-xs text-dim">
                                            {service.uptime['90d'].monitoring_started
                                                ? `Monitoring started ${formatDate(service.monitoring_started_on)}`
                                                : `Live since ${formatDate(service.monitoring_started_on)}`}
                                        </p>
                                        <div className="mt-3">
                                            <StatusHistoryBar history={service.history} />
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                )}

                {services.length > 0 && (
                    <section className="mt-10">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Uptime</p>
                        <div className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            {(['24h', '7d', '30d', '90d'] as const).map((key) => {
                                const labels = {
                                    '24h': 'Last 24 hours',
                                    '7d': 'Last 7 days',
                                    '30d': 'Last 30 days',
                                    '90d': 'Last 90 days',
                                };
                                const overallPct = services.length
                                    ? services.reduce(
                                          (sum, s) => sum + (s.uptime[key].percentage ?? 100),
                                          0,
                                      ) / services.length
                                    : null;

                                return (
                                    <div key={key} className="neu rounded-[14px] p-4">
                                        <p className="font-display text-2xl font-semibold tracking-tight">
                                            {overallPct === null ? '—' : `${overallPct.toFixed(2)}%`}
                                        </p>
                                        <p className="mt-1 text-xs text-dim">{labels[key]}</p>
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                )}

                <section className="mt-10 rounded-[16px] bg-surface p-5 text-sm leading-relaxed text-muted">
                    <p>
                        <span className="font-medium text-ink">How this is measured.</span> Every few minutes
                        an automated check records whether each service responded correctly. Uptime is the
                        share of recorded checks that came back healthy — a gap in the history bar means no
                        check ran, not that the service was up.
                    </p>
                    <p className="mt-2">
                        A service&apos;s bar only covers the time it has actually been monitored. Days before
                        monitoring began are shown as an empty outline, never counted as operational.
                    </p>
                </section>

                <section className="mt-10">
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Recent incidents
                    </p>
                    {recentIncidents.length === 0 ? (
                        <div className="mt-3 flex items-center justify-between rounded-[14px] border border-divider p-4">
                            <p className="text-sm text-ink">No incidents recorded in the last 30 days.</p>
                            <span className="rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                All clear
                            </span>
                        </div>
                    ) : (
                        <div className="mt-3 flex flex-col gap-3">
                            {recentIncidents.map((incident) => (
                                <IncidentCard key={incident.id} incident={incident} />
                            ))}
                        </div>
                    )}
                </section>

                {(support.title || support.description || support.link) && (
                    <section className="mt-10 rounded-[16px] border border-divider p-6 text-center">
                        {support.title && (
                            <p className="font-display text-lg font-semibold tracking-tight">
                                {support.title}
                            </p>
                        )}
                        {support.description && (
                            <p className="mt-1.5 text-sm text-muted">{support.description}</p>
                        )}
                        {support.link && (
                            <a
                                href={support.link}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="mt-4 inline-flex items-center justify-center rounded-full bg-accent px-5 py-2.5 text-sm font-medium text-accent-ink"
                            >
                                Get in touch
                            </a>
                        )}
                    </section>
                )}
            </main>

            <footer className="border-t border-divider px-5 py-6 text-center text-xs text-dim sm:px-6">
                © {new Date().getFullYear()} {brandName}
            </footer>
        </div>
    );
}

function IncidentCard({ incident }: { incident: IncidentItem }) {
    return (
        <div className="rounded-[14px] border border-divider p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="font-medium text-ink">{incident.title}</p>
                <span className="rounded-full bg-canvas px-2.5 py-0.5 text-[11px] font-semibold capitalize text-muted">
                    {incident.status}
                </span>
            </div>
            {incident.services.length > 0 && (
                <p className="mt-1 text-xs text-dim">{incident.services.map((s) => s.name).join(', ')}</p>
            )}
            {incident.description && <p className="mt-2 text-sm text-muted">{incident.description}</p>}
            {incident.updates.length > 0 && (
                <ul className="mt-3 flex flex-col gap-1.5 border-t border-divider pt-3">
                    {incident.updates.map((update) => (
                        <li key={update.id} className="text-xs text-dim">
                            <span className="font-medium capitalize text-ink">{update.status}</span> —{' '}
                            {update.message} · {new Date(update.created_at).toLocaleString()}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
