<?php

namespace App\Http\Middleware;

use App\Models\InstallationState;
use App\Models\LicenseState;
use App\Services\Licensing\LicenseService;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The revenue-critical gate the installer's own License step (M17.1)
 * only enforces once, at setup time — this is what keeps enforcing it
 * for the entire lifetime of the deployment. Without this, a license
 * could be activated once during install and then simply left to
 * expire/get revoked with nothing in the running application ever
 * noticing. Every request re-checks {@see LicenseState}, which is kept
 * honest by real, periodic calls to KMD-Platform (the `license:validate`
 * scheduled command) — never a static local flag.
 *
 * Pre-install, {@see EnsureApplicationIsInstalled} already routes
 * everything through /install, and the installer's own License step is
 * what actually enforces activation before Admin creation is reachable
 * — so this middleware only has anything to do once installed_at is set.
 *
 * A Super Admin whose license lapses must still be able to reach the
 * License page itself (to fix it) and log in/out — everyone and
 * everything else, portal and public site alike, is locked out. "Cannot
 * use the system without an active license" means the whole system, not
 * just the parts a customer would notice.
 */
class EnsureLicenseIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        // NexxBuild headless mode (config/cms.php): the owner's own instance, no licence enforcement.
        if (config('cms.headless')) {
            return $next($request);
        }

        if (! InstallationState::isInstalled()) {
            return $next($request);
        }

        $isExempt = $request->is('up') || $request->is('webhooks/*') || $request->is('build/*')
            || $request->is('storage/*')
            || $request->is('login') || $request->is('logout')
            || $request->is('portal/admin/platform') || $request->is('portal/admin/platform/*');

        if ($isExempt) {
            return $next($request);
        }

        if ($this->isUsable(LicenseState::current())) {
            return $next($request);
        }

        if ($request->user()?->can('manage-settings')) {
            return redirect()
                ->route('portal.admin.platform.license.edit')
                ->with('error', 'This installation requires an active license to continue. Please activate one below.');
        }

        return Inertia::render('Public/LicenseRequired')
            ->toResponse($request)
            ->setStatusCode(503);
    }

    /**
     * Mirrors the same "a network outage never demotes a real license to
     * invalid" philosophy {@see LicenseService} and the Readiness
     * checklist already apply — but for enforcement, not just a
     * dashboard label, that leniency needs a hard limit.
     * `licensing.stale_after_days` (defined but never actually read
     * anywhere before this) is that limit: a confirmed-valid license
     * survives KMD-Platform being unreachable for that many days before
     * this stops treating it as licensed.
     */
    private function isUsable(LicenseState $state): bool
    {
        if (! $state->isActivated()) {
            return false;
        }

        if ($state->last_check_outcome === 'valid') {
            return true;
        }

        if ($state->last_check_outcome === 'invalid') {
            return false;
        }

        if ($state->last_validated_at === null) {
            return false;
        }

        return $state->last_validated_at->diffInDays(now()) <= (int) config('licensing.stale_after_days');
    }
}
