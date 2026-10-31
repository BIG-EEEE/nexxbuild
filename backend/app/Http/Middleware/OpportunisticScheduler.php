<?php

namespace App\Http\Middleware;

use App\Models\InstallationState;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * A self-healing floor under real cron, not a replacement for it — a real
 * production incident (OTP mail sitting queued forever) traced back to
 * the host's cron simply never invoking `schedule:run` at all, silently,
 * with no error anywhere. Real cron firing every minute means the lock
 * below is almost always already held and this is a no-op; only when
 * cron has genuinely stopped does this pick up the slack.
 *
 * Runs from terminate(), never handle() — entirely after the response has
 * already been sent to the visitor (Symfony's Response::send() calls
 * fastcgi_finish_request() under PHP-FPM before this executes), so a slow
 * scheduled command can never add latency to a real request. Registered
 * globally on the `web` group so both public and portal traffic can
 * trigger it — public traffic volume is what makes this reliable even on
 * an install where staff barely touch the portal.
 */
class OpportunisticScheduler
{
    private const LOCK_KEY = 'scheduler:opportunistic:lock';

    /**
     * Recorded every time THIS class is the one invoking schedule:run —
     * the only other thing that ever calls schedule:run is the customer's
     * own cron job, so HealthCheckService can honestly tell the two apart
     * by checking whether a heartbeat update coincides with a recent
     * timestamp here (fallback-attributable) or not (real cron evidence).
     * See HealthCheckService::schedulerDiagnostics() for how this is used
     * — never fabricates "native cron is working," only ever reports what
     * can actually be proven from these two independent signals.
     */
    public const TRIGGER_KEY = 'scheduler:opportunistic:last-triggered-at';

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        // NexxBuild headless mode (config/cms.php): a real cron job runs `schedule:run` every minute
        // (deploy/cms/deploy-cms.sh), and the web pool deliberately cannot start processes
        // (proc_open is disabled), so this shared-hosting fallback is switched off.
        if (config('cms.headless')) {
            return;
        }

        if (! InstallationState::isInstalled()) {
            return;
        }

        // Atomic add — only the first request in any ~60s window wins
        // this, so concurrent traffic can never fire schedule:run twice
        // in the same window.
        if (! Cache::add(self::LOCK_KEY, true, 55)) {
            return;
        }

        Cache::put(self::TRIGGER_KEY, now()->toIso8601String(), 3600);

        try {
            Artisan::call('schedule:run');
        } catch (Throwable $e) {
            Log::warning('Opportunistic scheduler run failed', ['error' => $e->getMessage()]);
        }
    }
}
