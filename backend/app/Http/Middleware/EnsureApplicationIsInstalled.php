<?php

namespace App\Http\Middleware;

use App\Models\InstallationState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The server-side installer gate (M14) — enforced here, not by hiding a
 * link. Not installed: every non-installer route redirects to /install.
 * Installed: every installer route redirects away, so the setup flow can
 * never be re-run or re-exposed by visiting its URL directly.
 */
class EnsureApplicationIsInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        // NexxBuild headless mode (config/cms.php): no web installer; `php artisan cms:provision`.
        if (config('cms.headless')) {
            return $next($request);
        }

        $isInstallRoute = $request->is('install') || $request->is('install/*');

        // Health checks, webhooks, and built assets must never be blocked
        // by installer state — they're infrastructure, not application UI.
        $isExempt = $request->is('up') || $request->is('webhooks/*') || $request->is('build/*');

        if ($isExempt) {
            return $next($request);
        }

        $installed = InstallationState::isInstalled();

        if (! $installed && ! $isInstallRoute) {
            return redirect('/install');
        }

        if ($installed && $isInstallRoute) {
            return redirect('/');
        }

        return $next($request);
    }
}
