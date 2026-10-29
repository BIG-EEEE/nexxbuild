import { Link } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, TriangleAlert, XCircle } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';

type HealthResult = { status: 'operational' | 'degraded' | 'outage'; note: string | null };
type RequirementCheck = { key: string; label: string; status: 'pass' | 'warning' | 'fail'; message: string };

const HEALTH_LABELS: Record<string, string> = {
    application: 'Application',
    database: 'Database',
    storage: 'Storage',
    cache: 'Cache',
    queue: 'Queue',
    scheduler: 'Scheduler',
    email: 'Email',
    search: 'Search',
    paystack: 'Paystack',
    stripe: 'Stripe',
    google_oauth: 'Google Sign-In',
    recaptcha: 'reCAPTCHA',
    analytics: 'Google Analytics',
};

const HEALTH_ICON = {
    operational: <CheckCircle2 size={16} className="text-emerald-500" />,
    degraded: <TriangleAlert size={16} className="text-amber-500" />,
    outage: <XCircle size={16} className="text-red-500" />,
};

const REQUIREMENT_ICON = {
    pass: <CheckCircle2 size={16} className="text-emerald-500" />,
    warning: <TriangleAlert size={16} className="text-amber-500" />,
    fail: <XCircle size={16} className="text-red-500" />,
};

type SchedulerDiagnostics = {
    status: 'operational' | 'degraded' | 'outage';
    note: string | null;
    last_heartbeat_at: string | null;
    expected_interval_minutes: number;
    observed_interval_minutes: number | null;
    php_binary: string;
    artisan_path: string;
    environment: string;
    next_scheduled_task: { command: string; expression: string; next_run_at: string } | null;
    source: 'native_cron_confirmed' | 'fallback_only' | 'not_observed';
    source_note: string;
};

const SOURCE_LABELS: Record<SchedulerDiagnostics['source'], string> = {
    native_cron_confirmed: 'Native cron (best evidence available)',
    fallback_only: 'Web-traffic fallback only',
    not_observed: 'Not yet observed',
};

type MediaCapabilities = {
    upload: {
        effective_max_file_label: string;
        server_post_max_size: string;
        max_files_per_request: number;
        php_memory_limit: string;
        php_max_execution_time: number;
        limited_by: string;
    };
    image_processing: {
        gd_available: boolean;
        imagick_available: boolean;
        exif_available: boolean;
        fileinfo_available: boolean;
        supported_formats: string[];
        max_safe_megapixels: number;
    };
    storage: {
        writable: boolean;
        public_link_exists: boolean;
        available_label: string | null;
    };
};

function MiniCheck({ ok, label }: { ok: boolean; label: string }) {
    return (
        <div className="flex items-center gap-2 text-sm">
            {ok ? (
                <CheckCircle2 size={15} className="shrink-0 text-emerald-500" />
            ) : (
                <XCircle size={15} className="shrink-0 text-red-500" />
            )}
            <span className="text-ink">{label}</span>
        </div>
    );
}

function formatTimestamp(iso: string | null): string {
    if (!iso) return 'never';

    return new Date(iso).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'medium',
    });
}

function schedulerActionableExplanation(diag: SchedulerDiagnostics): string | null {
    if (diag.status === 'operational') return null;

    if (diag.last_heartbeat_at === null) {
        return "The scheduler has never recorded a heartbeat. This usually means the host's cron job isn't actually invoking `php artisan schedule:run` every minute — check the cron job is saved, active, and points at the correct site path and PHP binary. Running `php artisan schedule:run` manually over SSH updates this immediately if the app-side code is fine.";
    }

    return `The last recorded run was ${diag.observed_interval_minutes} minute(s) ago, but a heartbeat is expected every ${diag.expected_interval_minutes} minute(s). If this gap keeps growing, the cron job that used to work has stopped firing — verify it's still active in your hosting control panel.`;
}

export default function SystemHealth({
    checks,
    schedulerDiagnostics,
    serverRequirements,
    mediaCapabilities,
    appVersion,
    phpVersion,
    laravelVersion,
    environment,
    debug,
}: {
    checks: Record<string, HealthResult>;
    schedulerDiagnostics: SchedulerDiagnostics;
    serverRequirements: RequirementCheck[];
    mediaCapabilities: MediaCapabilities;
    appVersion: string;
    phpVersion: string;
    laravelVersion: string;
    environment: string;
    debug: boolean;
}) {
    const schedulerExplanation = schedulerActionableExplanation(schedulerDiagnostics);
    return (
        <PortalLayout>
            <Link
                href="/portal/admin/platform"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Platform
            </Link>

            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">System health</h1>
            <p className="mt-1 text-sm text-muted">
                Live checks — the same ones the public status page reports.
            </p>

            <div className="mt-6 flex flex-wrap gap-x-6 gap-y-1 text-xs text-dim">
                <span>KMD Agency {appVersion}</span>
                <span>PHP {phpVersion}</span>
                <span>Laravel {laravelVersion}</span>
                <span>Environment: {environment}</span>
                <span>Debug: {debug ? 'on' : 'off'}</span>
            </div>

            <div className="mt-8 grid gap-6 lg:grid-cols-2">
                <div className="neu rounded-[16px] p-6">
                    <h2 className="font-medium">Live checks</h2>
                    <div className="mt-3 flex flex-col divide-y divide-divider">
                        {Object.entries(checks).map(([key, result]) => (
                            <div key={key} className="flex items-start gap-3 py-3">
                                <span className="mt-0.5 shrink-0">{HEALTH_ICON[result.status]}</span>
                                <div className="min-w-0">
                                    <p className="text-sm font-medium text-ink">
                                        {HEALTH_LABELS[key] ?? key}
                                    </p>
                                    {result.note && <p className="mt-0.5 text-xs text-dim">{result.note}</p>}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="neu rounded-[16px] p-6">
                    <h2 className="font-medium">Server requirements</h2>
                    <p className="mt-1 text-xs text-dim">
                        The same checks the installer ran before this app was set up.
                    </p>
                    <div className="mt-3 flex flex-col divide-y divide-divider">
                        {serverRequirements.map((check) => (
                            <div key={check.key} className="flex items-start gap-3 py-2.5">
                                <span className="mt-0.5 shrink-0">{REQUIREMENT_ICON[check.status]}</span>
                                <div className="min-w-0">
                                    <p className="text-sm text-ink">{check.label}</p>
                                    <p className="mt-0.5 text-xs text-dim">{check.message}</p>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </div>

            <div className="neu mt-6 rounded-[16px] p-6">
                <div className="flex items-start gap-3">
                    <span className="mt-0.5 shrink-0">{HEALTH_ICON[schedulerDiagnostics.status]}</span>
                    <div className="min-w-0">
                        <h2 className="font-medium">Scheduler diagnostics</h2>
                        <p className="mt-1 text-xs text-dim">
                            What this server has actually observed about cron — not a guess.
                        </p>
                    </div>
                </div>

                <div className="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Last heartbeat
                        </p>
                        <p className="mt-0.5 text-ink">
                            {formatTimestamp(schedulerDiagnostics.last_heartbeat_at)}
                        </p>
                    </div>
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Source</p>
                        <p className="mt-0.5 text-ink">
                            {SOURCE_LABELS[schedulerDiagnostics.source]}
                        </p>
                    </div>
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Expected interval
                        </p>
                        <p className="mt-0.5 text-ink">
                            every {schedulerDiagnostics.expected_interval_minutes} min
                        </p>
                    </div>
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Observed gap
                        </p>
                        <p className="mt-0.5 text-ink">
                            {schedulerDiagnostics.observed_interval_minutes === null
                                ? 'n/a'
                                : `${schedulerDiagnostics.observed_interval_minutes} min ago`}
                        </p>
                    </div>
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            PHP binary
                        </p>
                        <p className="mt-0.5 break-all text-ink">{schedulerDiagnostics.php_binary}</p>
                    </div>
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Artisan path
                        </p>
                        <p className="mt-0.5 break-all text-ink">{schedulerDiagnostics.artisan_path}</p>
                    </div>
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Environment
                        </p>
                        <p className="mt-0.5 text-ink">{schedulerDiagnostics.environment}</p>
                    </div>
                    <div className="sm:col-span-2 lg:col-span-3">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Next scheduled task
                        </p>
                        {schedulerDiagnostics.next_scheduled_task ? (
                            <p className="mt-0.5 break-all text-ink">
                                <code className="text-xs">
                                    {schedulerDiagnostics.next_scheduled_task.command}
                                </code>{' '}
                                <span className="text-dim">
                                    ({schedulerDiagnostics.next_scheduled_task.expression}) — next at{' '}
                                    {formatTimestamp(schedulerDiagnostics.next_scheduled_task.next_run_at)}
                                </span>
                            </p>
                        ) : (
                            <p className="mt-0.5 text-dim">No scheduled tasks are registered.</p>
                        )}
                    </div>
                </div>

                {schedulerDiagnostics.source === 'fallback_only' && (
                    <p className="mt-4 rounded-[10px] bg-blue-500/10 p-3 text-xs text-blue-700 dark:text-blue-400">
                        {schedulerDiagnostics.source_note}
                    </p>
                )}

                {schedulerExplanation && (
                    <p className="mt-4 rounded-[10px] bg-amber-500/10 p-3 text-xs text-amber-700 dark:text-amber-400">
                        {schedulerExplanation}
                    </p>
                )}
            </div>

            <div className="neu mt-6 rounded-[16px] p-6">
                <h2 className="font-medium">Media &amp; upload capability</h2>
                <p className="mt-1 text-xs text-dim">
                    What this server actually allows — not a configuration override. Diagnostic only.
                </p>

                <div className="mt-4 grid gap-6 sm:grid-cols-3">
                    <div className="flex flex-col gap-2">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Upload limits
                        </p>
                        <MiniCheck
                            ok
                            label={`Maximum file: ${mediaCapabilities.upload.effective_max_file_label}`}
                        />
                        <MiniCheck
                            ok
                            label={`Maximum POST: ${mediaCapabilities.upload.server_post_max_size}`}
                        />
                        <MiniCheck
                            ok
                            label={`Files per request: ${mediaCapabilities.upload.max_files_per_request}`}
                        />
                        <MiniCheck ok label={`PHP memory: ${mediaCapabilities.upload.php_memory_limit}`} />
                        <p className="mt-1 text-xs text-dim">{mediaCapabilities.upload.limited_by}</p>
                    </div>

                    <div className="flex flex-col gap-2">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Image processing
                        </p>
                        <MiniCheck ok={mediaCapabilities.image_processing.gd_available} label="GD" />
                        <MiniCheck
                            ok={mediaCapabilities.image_processing.imagick_available}
                            label="Imagick"
                        />
                        <MiniCheck ok={mediaCapabilities.image_processing.exif_available} label="EXIF" />
                        <MiniCheck
                            ok={mediaCapabilities.image_processing.fileinfo_available}
                            label="Fileinfo"
                        />
                        <p className="mt-1 text-xs text-dim">
                            {mediaCapabilities.image_processing.supported_formats.join(', ')} — thumbnails
                            skip images above ~{mediaCapabilities.image_processing.max_safe_megapixels}MP.
                        </p>
                    </div>

                    <div className="flex flex-col gap-2">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Storage</p>
                        <MiniCheck ok={mediaCapabilities.storage.writable} label="Public disk writable" />
                        <MiniCheck
                            ok={mediaCapabilities.storage.public_link_exists}
                            label="Public storage linked"
                        />
                        {mediaCapabilities.storage.available_label && (
                            <p className="mt-1 text-xs text-dim">
                                {mediaCapabilities.storage.available_label} available
                            </p>
                        )}
                    </div>
                </div>
            </div>
        </PortalLayout>
    );
}
