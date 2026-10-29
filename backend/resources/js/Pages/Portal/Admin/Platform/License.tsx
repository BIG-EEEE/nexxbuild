import { Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    DownloadCloud,
    KeyRound,
    RefreshCw,
    ShieldAlert,
    ShieldCheck,
    ShieldOff,
    ShieldQuestion,
    Trash2,
} from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type LicenseStatusValue =
    'pending' | 'active' | 'expired' | 'suspended' | 'revoked' | 'disabled' | 'trial' | 'cancelled' | null;

type LicenseDetails = {
    is_activated: boolean;
    license_key: string | null;
    domain: string | null;
    status: LicenseStatusValue;
    type: string | null;
    activations_used: number | null;
    activations_limit: number | null;
    expires_at: string | null;
    support_expires_at: string | null;
    support_expired: boolean;
    activated_at: string | null;
    last_validated_at: string | null;
    last_checked_at: string | null;
    last_check_outcome: 'valid' | 'invalid' | 'unreachable' | null;
    last_error_message: string | null;
};

// Mirrors KMD-Platform's own LicenseStatus::badgeVariant() mapping
// (verified by reading that enum directly) so the color a Super Admin
// sees here never disagrees with what KMD-Platform itself considers the
// license to be.
const STATUS_STYLES: Record<string, string> = {
    active: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    trial: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    pending: 'bg-blue-500/10 text-blue-700 dark:text-blue-300',
    expired: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    suspended: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
    revoked: 'bg-red-500/10 text-red-700 dark:text-red-300',
    disabled: 'bg-red-500/10 text-red-700 dark:text-red-300',
    cancelled: 'bg-red-500/10 text-red-700 dark:text-red-300',
};

const STATUS_LABELS: Record<string, string> = {
    active: 'Active',
    trial: 'Trial',
    pending: 'Pending',
    expired: 'Expired',
    suspended: 'Suspended',
    revoked: 'Revoked',
    disabled: 'Disabled',
    cancelled: 'Cancelled',
};

function formatDate(value: string | null): string {
    if (!value) return 'Not available';
    return new Date(value).toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' });
}

function relativeTime(value: string | null): string {
    if (!value) return 'Never';
    const diffMs = Date.now() - new Date(value).getTime();
    const minutes = Math.round(diffMs / 60000);
    if (minutes < 1) return 'Just now';
    if (minutes < 60) return `${minutes} minute${minutes === 1 ? '' : 's'} ago`;
    const hours = Math.round(minutes / 60);
    if (hours < 24) return `${hours} hour${hours === 1 ? '' : 's'} ago`;
    const days = Math.round(hours / 24);
    return `${days} day${days === 1 ? '' : 's'} ago`;
}

function ActivationForm({
    platformConfigured,
    demoMode,
}: {
    platformConfigured: boolean;
    demoMode: boolean;
}) {
    const { data, setData, post, processing, errors } = useForm({ license_key: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/admin/platform/license');
    }

    return (
        <div className="neu mt-8 max-w-lg rounded-[16px] p-6">
            <div className="flex items-center gap-3">
                <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-accent/10 text-accent">
                    <KeyRound size={20} />
                </span>
                <div>
                    <p className="font-semibold tracking-tight">Activate a license</p>
                    <p className="mt-0.5 text-sm text-muted">
                        Enter the license key you received at purchase.
                    </p>
                </div>
            </div>

            {!platformConfigured && (
                <p className="mt-4 rounded-[10px] bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-700 dark:text-amber-300">
                    The licensing platform URL isn&apos;t configured for this deployment yet (
                    <code>LICENSE_PLATFORM_URL</code>). Activation will fail until it is.
                </p>
            )}

            <form onSubmit={submit} className="mt-4 flex flex-col gap-4">
                <Field label="License key" htmlFor="license_key" error={errors.license_key}>
                    <Input
                        id="license_key"
                        className={inputClasses}
                        value={data.license_key}
                        onChange={(e) => setData('license_key', e.target.value)}
                        placeholder="KMD-XXXX-XXXX-XXXX-XXXX"
                        autoComplete="off"
                        disabled={demoMode}
                    />
                </Field>
                <div className="flex justify-end">
                    <Button type="submit" disabled={processing || demoMode}>
                        Activate license
                    </Button>
                </div>
            </form>
        </div>
    );
}

function StatCard({ label, value, sub }: { label: string; value: string; sub?: string }) {
    return (
        <div className="rounded-[12px] border border-divider p-4">
            <p className="text-xs font-medium uppercase tracking-wider text-dim">{label}</p>
            <p className="mt-1.5 text-sm font-medium text-ink">{value}</p>
            {sub && <p className="mt-0.5 text-xs text-dim">{sub}</p>}
        </div>
    );
}

function StatusCard({
    license,
    productSlug,
    demoMode,
}: {
    license: LicenseDetails;
    productSlug: string;
    demoMode: boolean;
}) {
    const [refreshing, setRefreshing] = useState(false);

    function refresh() {
        setRefreshing(true);
        router.post(
            '/portal/admin/platform/license/refresh',
            {},
            { preserveScroll: true, onFinish: () => setRefreshing(false) },
        );
    }

    function remove() {
        if (confirm('Remove this license from the installation? This deactivates it on this domain.')) {
            router.delete('/portal/admin/platform/license', { preserveScroll: true });
        }
    }

    const unreachable = license.last_check_outcome === 'unreachable';
    const status = license.status;
    const badgeClass = status ? STATUS_STYLES[status] : 'bg-canvas text-dim';
    const badgeLabel = status ? STATUS_LABELS[status] : 'Pending verification';

    return (
        <div className="neu mt-8 max-w-2xl rounded-[16px] p-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <span
                        className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-full ${badgeClass}`}
                    >
                        {status === 'active' || status === 'trial' ? (
                            <ShieldCheck size={20} />
                        ) : status === 'revoked' || status === 'disabled' || status === 'cancelled' ? (
                            <ShieldOff size={20} />
                        ) : status === 'expired' || status === 'suspended' ? (
                            <ShieldAlert size={20} />
                        ) : (
                            <ShieldQuestion size={20} />
                        )}
                    </span>
                    <div>
                        <p className="font-semibold tracking-tight">{productSlug}</p>
                        <span
                            className={`mt-1 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ${badgeClass}`}
                        >
                            {badgeLabel}
                        </span>
                    </div>
                </div>
                <div className="flex items-center gap-2">
                    <Button variant="secondary" size="sm" onClick={refresh} disabled={refreshing || demoMode}>
                        <RefreshCw size={14} />
                        Refresh license
                    </Button>
                    <button
                        type="button"
                        onClick={remove}
                        disabled={demoMode}
                        aria-label="Remove license"
                        className="flex h-9 w-9 items-center justify-center rounded-[10px] text-dim transition-colors hover:bg-canvas hover:text-red-500 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent disabled:hover:text-dim"
                    >
                        <Trash2 size={15} />
                    </button>
                </div>
            </div>

            {demoMode && (
                <p className="mt-4 rounded-[10px] bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-700 dark:text-amber-300">
                    Live demo — the license key and domain are masked, and activation controls are disabled.
                    Install KMD Agency on your own server to manage licensing.
                </p>
            )}

            {unreachable && (
                <p className="mt-4 rounded-[10px] bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-700 dark:text-amber-300">
                    Could not reach the licensing server on the last check — showing the last known status.
                    {license.last_error_message && ` (${license.last_error_message})`}
                </p>
            )}
            {!unreachable && license.last_check_outcome === 'invalid' && license.last_error_message && (
                <p className="mt-4 rounded-[10px] bg-red-500/10 px-3.5 py-2.5 text-xs text-red-700 dark:text-red-300">
                    {license.last_error_message}
                </p>
            )}

            <div className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                <StatCard label="Type" value={license.type ?? 'Not available'} />
                <StatCard label="Domain" value={license.domain ?? 'Not available'} />
                <StatCard label="Activated" value={formatDate(license.activated_at)} />
                <StatCard
                    label="Expires"
                    value={license.expires_at ? formatDate(license.expires_at) : 'No expiration'}
                />
                <StatCard
                    label="Support until"
                    value={
                        license.support_expires_at ? formatDate(license.support_expires_at) : 'Not available'
                    }
                    sub={license.support_expired ? 'Support period has ended' : undefined}
                />
                <StatCard
                    label="Activations"
                    value={
                        license.activations_used !== null
                            ? `${license.activations_used} / ${license.activations_limit ?? 'Unlimited'}`
                            : 'Not available'
                    }
                />
            </div>

            <p className="mt-4 text-xs text-dim">
                Last validated {relativeTime(license.last_validated_at)}
                {license.last_checked_at !== license.last_validated_at &&
                    ` · last checked ${relativeTime(license.last_checked_at)}`}
            </p>
        </div>
    );
}

type UpdateCheck = {
    latestVersion: string | null;
    updateAvailable: boolean;
    changelog: string | null;
    lastCheckedAt: string | null;
    lastCheckOutcome: 'checked' | 'unreachable' | 'failed' | null;
    lastErrorMessage: string | null;
};

type UpdateHistoryEntry = {
    previousVersion: string;
    newVersion: string;
    startedAt: string;
    completedAt: string | null;
    status: 'in_progress' | 'completed' | 'failed' | 'rolled_back';
    failureReason: string | null;
};

const UPDATE_HISTORY_STYLES: Record<string, string> = {
    completed: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    in_progress: 'bg-blue-500/10 text-blue-700 dark:text-blue-300',
    failed: 'bg-red-500/10 text-red-700 dark:text-red-300',
    rolled_back: 'bg-amber-500/10 text-amber-700 dark:text-amber-300',
};

const UPDATE_HISTORY_LABELS: Record<string, string> = {
    completed: 'Completed',
    in_progress: 'In progress',
    failed: 'Failed',
    rolled_back: 'Rolled back',
};

function UpdatesCard({
    updateCheck,
    currentVersion,
    demoMode,
    licenseActive,
}: {
    updateCheck: UpdateCheck;
    currentVersion: string;
    demoMode: boolean;
    licenseActive: boolean;
}) {
    const [checking, setChecking] = useState(false);
    const [installing, setInstalling] = useState(false);

    function checkForUpdates() {
        setChecking(true);
        router.post(
            '/portal/admin/platform/update/check',
            {},
            { preserveScroll: true, onFinish: () => setChecking(false) },
        );
    }

    function installUpdate() {
        if (
            !confirm(
                `Update to version ${updateCheck.latestVersion}? The site will briefly go into maintenance mode.`,
            )
        ) {
            return;
        }
        setInstalling(true);
        router.post(
            '/portal/admin/platform/update/install',
            {},
            { preserveScroll: true, onFinish: () => setInstalling(false) },
        );
    }

    const state: 'up_to_date' | 'update_available' | 'check_failed' | 'unreachable' | 'never_checked' =
        updateCheck.lastCheckOutcome === null
            ? 'never_checked'
            : updateCheck.lastCheckOutcome === 'unreachable'
              ? 'unreachable'
              : updateCheck.lastCheckOutcome === 'failed'
                ? 'check_failed'
                : updateCheck.updateAvailable
                  ? 'update_available'
                  : 'up_to_date';

    const badgeClass =
        state === 'update_available'
            ? 'bg-blue-500/10 text-blue-700 dark:text-blue-300'
            : state === 'up_to_date'
              ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
              : state === 'unreachable' || state === 'check_failed'
                ? 'bg-amber-500/10 text-amber-700 dark:text-amber-300'
                : 'bg-canvas text-dim';

    const badgeLabel = {
        up_to_date: 'Up to date',
        update_available: 'Update available',
        unreachable: 'Unable to check for updates',
        check_failed: 'Check failed',
        never_checked: 'Never checked',
    }[state];

    return (
        <div className="neu mt-6 max-w-2xl rounded-[16px] p-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <span
                        className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-full ${badgeClass}`}
                    >
                        <DownloadCloud size={20} />
                    </span>
                    <div>
                        <p className="font-semibold tracking-tight">Software updates</p>
                        <span
                            className={`mt-1 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ${badgeClass}`}
                        >
                            {badgeLabel}
                        </span>
                    </div>
                </div>
                <div className="flex items-center gap-2">
                    <Button
                        variant="secondary"
                        size="sm"
                        onClick={checkForUpdates}
                        disabled={checking || demoMode || !licenseActive}
                    >
                        <RefreshCw size={14} />
                        {checking ? 'Checking…' : 'Check for updates'}
                    </Button>
                    {state === 'update_available' && (
                        <Button size="sm" onClick={installUpdate} disabled={installing || demoMode}>
                            {installing ? 'Updating…' : 'Update now'}
                        </Button>
                    )}
                </div>
            </div>

            {state === 'unreachable' && (
                <p className="mt-4 rounded-[10px] bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-700 dark:text-amber-300">
                    Could not reach the update server on the last check — this is separate from your license
                    status.
                    {updateCheck.lastErrorMessage && ` (${updateCheck.lastErrorMessage})`}
                </p>
            )}
            {state === 'check_failed' && updateCheck.lastErrorMessage && (
                <p className="mt-4 rounded-[10px] bg-red-500/10 px-3.5 py-2.5 text-xs text-red-700 dark:text-red-300">
                    {updateCheck.lastErrorMessage}
                </p>
            )}
            {!licenseActive && (
                <p className="mt-4 rounded-[10px] bg-canvas px-3.5 py-2.5 text-xs text-dim">
                    A valid, active license is required to check for or install updates.
                </p>
            )}

            <div className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                <StatCard label="Current version" value={currentVersion} />
                <StatCard label="Latest available" value={updateCheck.latestVersion ?? 'Not available'} />
                <StatCard label="Last checked" value={relativeTime(updateCheck.lastCheckedAt)} />
            </div>

            {state === 'update_available' && updateCheck.changelog && (
                <p className="mt-4 text-sm leading-relaxed text-muted">{updateCheck.changelog}</p>
            )}
        </div>
    );
}

function UpdateHistoryCard({ history }: { history: UpdateHistoryEntry[] }) {
    if (history.length === 0) {
        return null;
    }

    return (
        <div className="neu mt-6 max-w-2xl rounded-[16px] p-6">
            <p className="font-semibold tracking-tight">Update history</p>
            <div className="mt-4 flex flex-col divide-y divide-divider">
                {history.map((entry, i) => (
                    <div
                        key={i}
                        className="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <div>
                            <p className="text-sm font-medium text-ink">
                                {entry.previousVersion} → {entry.newVersion}
                            </p>
                            <p className="mt-0.5 text-xs text-dim">
                                {relativeTime(entry.startedAt)}
                                {entry.failureReason && ` · ${entry.failureReason}`}
                            </p>
                        </div>
                        <span
                            className={`shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold ${UPDATE_HISTORY_STYLES[entry.status]}`}
                        >
                            {UPDATE_HISTORY_LABELS[entry.status]}
                        </span>
                    </div>
                ))}
            </div>
        </div>
    );
}

type OperationsSettings = {
    updateCheckIntervalHours: number;
    licenseValidationIntervalHours: number;
    mediaMaxUploadKb: number;
    updateCheckIntervalOverridden: boolean;
    licenseValidationIntervalOverridden: boolean;
    mediaMaxUploadKbOverridden: boolean;
};

// Config-audit follow-up — these three were env-only despite being the
// kind of thing a Super Admin reasonably expects to tune without editing
// code (see AppServiceProvider::applyPlatformOperationsSettings()).
// Clearing a field back to blank and saving resets it to the .env/config
// default, rather than requiring a separate "reset" action.
function SchedulerLimitsCard({ operations, demoMode }: { operations: OperationsSettings; demoMode: boolean }) {
    const { data, setData, put, processing, errors } = useForm({
        update_check_interval_hours: String(operations.updateCheckIntervalHours),
        license_validation_interval_hours: String(operations.licenseValidationIntervalHours),
        media_max_upload_kb: String(operations.mediaMaxUploadKb),
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/platform/operations', { preserveScroll: true });
    }

    return (
        <div className="neu mt-6 max-w-2xl rounded-[16px] p-6">
            <p className="font-semibold tracking-tight">Scheduler &amp; upload limits</p>
            <p className="mt-1 text-sm text-muted">
                Previously fixed at deploy time — now adjustable here. Clear a field and save to fall
                back to this server&apos;s own default.
            </p>

            <form onSubmit={submit} className="mt-4 grid gap-4 sm:grid-cols-3">
                <Field
                    label="Update check interval (hours)"
                    htmlFor="update_check_interval_hours"
                    error={errors.update_check_interval_hours}
                >
                    <Input
                        id="update_check_interval_hours"
                        type="number"
                        min={1}
                        max={168}
                        className={inputClasses}
                        value={data.update_check_interval_hours}
                        onChange={(e) => setData('update_check_interval_hours', e.target.value)}
                        placeholder={String(operations.updateCheckIntervalHours)}
                    />
                    {!operations.updateCheckIntervalOverridden && (
                        <p className="mt-1 text-xs text-dim">Currently using the server default.</p>
                    )}
                </Field>
                <Field
                    label="License validation interval (hours)"
                    htmlFor="license_validation_interval_hours"
                    error={errors.license_validation_interval_hours}
                >
                    <Input
                        id="license_validation_interval_hours"
                        type="number"
                        min={1}
                        max={168}
                        className={inputClasses}
                        value={data.license_validation_interval_hours}
                        onChange={(e) => setData('license_validation_interval_hours', e.target.value)}
                        placeholder={String(operations.licenseValidationIntervalHours)}
                    />
                    {!operations.licenseValidationIntervalOverridden && (
                        <p className="mt-1 text-xs text-dim">Currently using the server default.</p>
                    )}
                </Field>
                <Field
                    label="Max media upload (KB)"
                    htmlFor="media_max_upload_kb"
                    error={errors.media_max_upload_kb}
                >
                    <Input
                        id="media_max_upload_kb"
                        type="number"
                        min={100}
                        className={inputClasses}
                        value={data.media_max_upload_kb}
                        onChange={(e) => setData('media_max_upload_kb', e.target.value)}
                        placeholder={String(operations.mediaMaxUploadKb)}
                    />
                    {!operations.mediaMaxUploadKbOverridden && (
                        <p className="mt-1 text-xs text-dim">Currently using the server default.</p>
                    )}
                </Field>

                <div className="sm:col-span-3">
                    <Button type="submit" size="sm" disabled={processing || demoMode}>
                        {processing ? 'Saving…' : 'Save'}
                    </Button>
                </div>
            </form>
        </div>
    );
}

export default function PlatformLicense({
    license,
    installationId,
    platformConfigured,
    productSlug,
    demoMode,
    updateCheck,
    updateHistory,
    currentVersion,
    operations,
}: {
    license: LicenseDetails;
    installationId: string | null;
    platformConfigured: boolean;
    productSlug: string;
    demoMode: boolean;
    updateCheck: UpdateCheck;
    updateHistory: UpdateHistoryEntry[];
    currentVersion: string;
    operations: OperationsSettings;
}) {
    return (
        <PortalLayout>
            <Link
                href="/portal/admin/platform"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Platform
            </Link>

            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">License</h1>
            <p className="mt-1 text-sm text-muted">
                This deployment&apos;s license, activated and validated against KMD-Platform.
            </p>

            {license.is_activated ? (
                <StatusCard license={license} productSlug={productSlug} demoMode={demoMode} />
            ) : (
                <ActivationForm platformConfigured={platformConfigured} demoMode={demoMode} />
            )}

            {installationId && <p className="mt-4 text-xs text-dim">Installation ID: {installationId}</p>}

            <UpdatesCard
                updateCheck={updateCheck}
                currentVersion={currentVersion}
                demoMode={demoMode}
                licenseActive={license.last_check_outcome === 'valid'}
            />
            <UpdateHistoryCard history={updateHistory} />
            <SchedulerLimitsCard operations={operations} demoMode={demoMode} />
        </PortalLayout>
    );
}
