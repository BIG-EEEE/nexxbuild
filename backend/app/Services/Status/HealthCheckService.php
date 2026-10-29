<?php

namespace App\Services\Status;

use App\Http\Middleware\OpportunisticScheduler;
use App\Models\GoogleAuthSetting;
use App\Models\PaymentSetting;
use App\Models\RecaptchaSetting;
use App\Models\SiteSetting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Real, cheap checks for every `internal_key` a StatusService can carry
 * (M14). Nothing here calls an external API on every request — payment
 * providers are evaluated from their own configuration, not a live probe.
 *
 * @phpstan-type CheckResult array{status: 'operational'|'degraded'|'outage', note: string|null}
 */
class HealthCheckService
{
    /**
     * @return array<string, array{status: 'operational'|'degraded'|'outage', note: string|null}>
     */
    public function runAll(): array
    {
        return [
            'application' => $this->application(),
            'database' => $this->database(),
            'storage' => $this->storage(),
            'cache' => $this->cache(),
            'queue' => $this->queue(),
            'scheduler' => $this->scheduler(),
            'email' => $this->email(),
            'search' => $this->search(),
            'paystack' => $this->paymentProvider('paystack'),
            'stripe' => $this->paymentProvider('stripe'),
            'google_oauth' => $this->googleOAuth(),
            'recaptcha' => $this->recaptcha(),
            'analytics' => $this->analytics(),
        ];
    }

    /**
     * Optional integrations never read as "outage" merely for being
     * unconfigured — that's the expected state for most installs, not a
     * problem. "degraded" here just means "not set up yet."
     *
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    private function googleOAuth(): array
    {
        $settings = GoogleAuthSetting::current();

        if (! $settings->enabled) {
            return ['status' => 'degraded', 'note' => 'Not enabled — optional.'];
        }

        return $settings->isConfigured()
            ? ['status' => 'operational', 'note' => null]
            : ['status' => 'degraded', 'note' => 'Enabled but missing a client ID/secret.'];
    }

    /**
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    private function recaptcha(): array
    {
        $settings = RecaptchaSetting::current();

        if (! $settings->enabled) {
            return ['status' => 'degraded', 'note' => 'Not enabled — optional.'];
        }

        return $settings->isConfigured()
            ? ['status' => 'operational', 'note' => null]
            : ['status' => 'degraded', 'note' => 'Enabled but missing a site/secret key.'];
    }

    /**
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    private function analytics(): array
    {
        $settings = SiteSetting::current();

        if (! $settings->ga4_enabled) {
            return ['status' => 'degraded', 'note' => 'Not enabled — optional.'];
        }

        return filled($settings->ga4_measurement_id)
            ? ['status' => 'operational', 'note' => null]
            : ['status' => 'degraded', 'note' => 'Enabled but missing a measurement ID.'];
    }

    /**
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    public function application(): array
    {
        return ['status' => 'operational', 'note' => null];
    }

    /**
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    public function database(): array
    {
        try {
            $start = microtime(true);
            DB::connection()->select('select 1');
            $ms = (microtime(true) - $start) * 1000;

            return $ms > 500
                ? ['status' => 'degraded', 'note' => 'Queries are responding slower than usual.']
                : ['status' => 'operational', 'note' => null];
        } catch (\Throwable) {
            return ['status' => 'outage', 'note' => 'The database is unreachable.'];
        }
    }

    /**
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    public function storage(): array
    {
        try {
            $disk = Storage::disk('public');
            $probe = '.status-probe';
            $disk->put($probe, (string) time());
            $ok = $disk->exists($probe);
            $disk->delete($probe);

            return $ok
                ? ['status' => 'operational', 'note' => null]
                : ['status' => 'outage', 'note' => 'Storage write/read check failed.'];
        } catch (\Throwable) {
            return ['status' => 'outage', 'note' => 'Storage is not accessible.'];
        }
    }

    /**
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    public function cache(): array
    {
        try {
            $key = 'status-probe-'.now()->timestamp;
            Cache::put($key, true, 10);
            $ok = Cache::get($key) === true;
            Cache::forget($key);

            return $ok
                ? ['status' => 'operational', 'note' => null]
                : ['status' => 'outage', 'note' => 'Cache write/read check failed.'];
        } catch (\Throwable) {
            return ['status' => 'outage', 'note' => 'The cache backend is not accessible.'];
        }
    }

    /**
     * The queue has no "ping" of its own — a pending-jobs count climbing
     * without bound is the honest signal something downstream stopped
     * processing, not a live worker heartbeat this request can await.
     *
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    public function queue(): array
    {
        try {
            $pending = DB::table('jobs')->count();
            $failed = DB::table('failed_jobs')->count();

            if ($pending > 500) {
                return ['status' => 'degraded', 'note' => "{$pending} jobs are waiting to be processed."];
            }

            return [
                'status' => 'operational',
                'note' => $failed > 0 ? "{$failed} job(s) have failed recently." : null,
            ];
        } catch (\Throwable) {
            // A non-database queue driver (redis/sqs) has no `jobs` table
            // to inspect — that's not a failure, just nothing this cheap
            // check can observe.
            return ['status' => 'operational', 'note' => null];
        }
    }

    /**
     * The scheduler proves itself by running — status:heartbeat updates
     * this cache key every time cron actually invokes `schedule:run`. If
     * that stopped happening, this key goes stale and stays stale.
     *
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    public function scheduler(): array
    {
        $raw = Cache::get('status:scheduler:last-ran-at');

        // Stored as an ISO string, never a raw Carbon object — the
        // 'database' cache driver serializes non-scalars with PHP's
        // serialize(), and unserializing a Carbon instance back out came
        // back as __PHP_Incomplete_Class on this host (a real bug: the
        // scheduler read as permanently "degraded" even right after a
        // genuine heartbeat run). A plain string round-trips safely.
        if (! is_string($raw)) {
            return ['status' => 'degraded', 'note' => 'No scheduled run has been recorded yet.'];
        }

        try {
            $last = Carbon::parse($raw);
        } catch (\Throwable) {
            return ['status' => 'degraded', 'note' => 'No scheduled run has been recorded yet.'];
        }

        // diffInMinutes() returns a signed value (negative for a past
        // $last) — this was a real bug: the "outage" branch below was
        // unreachable, since $last is always in the past.
        $minutesAgo = abs(now()->diffInMinutes($last));

        return $minutesAgo > 15
            ? ['status' => 'outage', 'note' => "Last scheduled run was {$minutesAgo} minutes ago."]
            : ['status' => 'operational', 'note' => null];
    }

    /**
     * The richer, authenticated-only counterpart to scheduler() — never
     * shown on the public /status page, since it exposes host paths and
     * environment that the public check deliberately keeps out. Every
     * field here is something this class actually observed (a cache read,
     * a filesystem constant, the app's own Schedule definition) — never a
     * guess or a hardcoded "looks fine" value, so an admin debugging "why
     * is this degraded" gets the same evidence this class used to decide
     * that, not a restatement of the status.
     *
     * @return array{
     *     status: 'operational'|'degraded'|'outage',
     *     note: string|null,
     *     last_heartbeat_at: string|null,
     *     expected_interval_minutes: int,
     *     observed_interval_minutes: int|null,
     *     php_binary: string,
     *     artisan_path: string,
     *     environment: string,
     *     next_scheduled_task: array{command: string, expression: string, next_run_at: string}|null,
     *     source: 'native_cron_confirmed'|'fallback_only'|'not_observed',
     *     source_note: string,
     * }
     */
    public function schedulerDiagnostics(): array
    {
        $base = $this->scheduler();

        $raw = Cache::get('status:scheduler:last-ran-at');
        $last = null;

        if (is_string($raw)) {
            try {
                $last = Carbon::parse($raw);
            } catch (\Throwable) {
                $last = null;
            }
        }

        [$source, $sourceNote] = $this->schedulerSource($last);

        return [
            ...$base,
            'last_heartbeat_at' => $last?->toIso8601String(),
            // status:heartbeat runs everyFiveMinutes() in routes/console.php —
            // kept as a literal here rather than re-parsing the schedule for
            // this one already-known value.
            'expected_interval_minutes' => 5,
            'observed_interval_minutes' => $last ? (int) abs(now()->diffInMinutes($last)) : null,
            'php_binary' => PHP_BINARY,
            'artisan_path' => base_path('artisan'),
            'environment' => config('app.env'),
            'next_scheduled_task' => $this->nextScheduledTask(),
            'source' => $source,
            'source_note' => $sourceNote,
        ];
    }

    /**
     * PHP has no way to inspect the host's real crontab — the only two
     * things that ever invoke `schedule:run` in this app are the
     * customer's own cron job and OpportunisticScheduler (see that
     * class's TRIGGER_KEY). So the honest, provable signal available here
     * is: did the built-in web-traffic fallback fire at (or immediately
     * before) the same moment the heartbeat last updated? If so, that
     * heartbeat is attributable to the fallback, not necessarily native
     * cron — reported as such rather than silently counted as "cron is
     * working." This can under-credit a genuinely working cron in the
     * rare case both mechanisms race in the same minute, but it never
     * over-claims evidence that doesn't exist, which is the direction
     * that matters for a health check.
     *
     * @return array{0: 'native_cron_confirmed'|'fallback_only'|'not_observed', 1: string}
     */
    private function schedulerSource(?Carbon $lastHeartbeat): array
    {
        if ($lastHeartbeat === null) {
            return ['not_observed', 'No scheduled run has ever been recorded by this application.'];
        }

        $triggerRaw = Cache::get(OpportunisticScheduler::TRIGGER_KEY);
        $trigger = is_string($triggerRaw) ? Carbon::parse($triggerRaw) : null;

        if ($trigger !== null && abs($lastHeartbeat->diffInSeconds($trigger)) <= 90) {
            return [
                'fallback_only',
                'The scheduler is running, but the only evidence found is the built-in web-traffic fallback — no independent sign that this server\'s own cron job fired. This keeps working as long as the site keeps receiving requests, but native cron would be more resilient during a genuinely quiet window.',
            ];
        }

        return [
            'native_cron_confirmed',
            'The last recorded run does not coincide with the web-traffic fallback, which is the evidence available that this server\'s own cron job is actually invoking the scheduler.',
        ];
    }

    /**
     * @return array{command: string, expression: string, next_run_at: string}|null
     */
    private function nextScheduledTask(): ?array
    {
        $now = Carbon::now();
        $soonestAt = null;
        $soonestEvent = null;

        foreach (app(Schedule::class)->events() as $event) {
            try {
                $next = Carbon::instance($event->nextRunDate($now));
            } catch (\Throwable) {
                continue;
            }

            if ($soonestAt === null || $next->lt($soonestAt)) {
                $soonestAt = $next;
                $soonestEvent = $event;
            }
        }

        if ($soonestAt === null || $soonestEvent === null) {
            return null;
        }

        // The raw command carries the resolved PHP binary as a quoted
        // absolute path (e.g. '/opt/alt/php83/usr/bin/php' 'artisan' ...) —
        // trimmed down to just the artisan invocation for display, since
        // php_binary above already surfaces the binary path on its own.
        $command = preg_replace("/^.*?artisan['\"]?\s+/", 'artisan ', trim((string) $soonestEvent->command))
            ?? trim((string) $soonestEvent->command);

        return [
            'command' => $command,
            'expression' => $soonestEvent->getExpression(),
            'next_run_at' => $soonestAt->toIso8601String(),
        ];
    }

    /**
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    public function email(): array
    {
        $mailer = config('mail.default');

        if ($mailer === 'log') {
            return ['status' => 'degraded', 'note' => 'Email is set to log-only — no mailer is configured yet.'];
        }

        $host = config('mail.mailers.smtp.host');

        return $host
            ? ['status' => 'operational', 'note' => null]
            : ['status' => 'degraded', 'note' => 'Mail transport is not fully configured.'];
    }

    /**
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    public function search(): array
    {
        try {
            DB::table('posts')->limit(1)->count();

            return ['status' => 'operational', 'note' => null];
        } catch (\Throwable) {
            return ['status' => 'outage', 'note' => 'Search depends on the database, which is unreachable.'];
        }
    }

    /**
     * Reflects configuration, not a live external API call on every
     * request (M14 §"do not make an external API call on every public
     * page request") — an enabled, configured provider reads as
     * operational; a configured-but-disabled one reads as degraded.
     *
     * @return array{status: 'operational'|'degraded'|'outage', note: string|null}
     */
    private function paymentProvider(string $provider): array
    {
        $setting = PaymentSetting::query()->where('provider', $provider)->first();

        if (! $setting || ! $setting->isConfigured()) {
            return ['status' => 'degraded', 'note' => 'Not yet configured.'];
        }

        return $setting->enabled
            ? ['status' => 'operational', 'note' => null]
            : ['status' => 'degraded', 'note' => 'Configured but not the active provider.'];
    }
}
