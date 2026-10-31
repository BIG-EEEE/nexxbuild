<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Coming Soon / maintenance mode (M14) — a public-availability control,
 * enforced server-side. Renders the Coming Soon page in place, for
 * whatever public URL was requested, rather than redirecting to a
 * dedicated route — there is nothing to redirect back from, so no
 * redirect loop is possible by construction.
 *
 * The portal, installer, status page, webhooks, and built assets are
 * never gated: a Super Admin must always be able to reach the real site
 * to configure it, and system-operations surfaces are a separate concern
 * from "is the marketing site launched yet".
 */
class EnsurePublicSiteIsLaunched
{
    public function handle(Request $request, Closure $next): Response
    {
        // NexxBuild headless mode (config/cms.php): there is no public site here to hold back.
        if (config('cms.headless')) {
            return $next($request);
        }

        $isExempt = $request->is('portal') || $request->is('portal/*')
            || $request->is('install') || $request->is('install/*')
            || $request->is('status') || $request->is('status/*')
            || $request->is('up') || $request->is('webhooks/*') || $request->is('build/*')
            || $request->is('storage/*')
            || $request->is('login') || $request->is('logout');

        if ($isExempt) {
            return $next($request);
        }

        $settings = SiteSetting::current();

        if (! $settings->coming_soon_enabled) {
            return $next($request);
        }

        if ($request->user()?->hasRole('Super Admin')) {
            return $next($request);
        }

        $response = Inertia::render('Public/ComingSoon', [
            'seo' => [
                'title' => $settings->coming_soon_headline ?: "{$settings->brand_name} — Coming soon",
                'description' => $settings->coming_soon_message,
                'robots' => 'noindex,nofollow',
            ],
            'settings' => [
                'headline' => $settings->coming_soon_headline,
                'message' => $settings->coming_soon_message,
                'launch_at' => $settings->coming_soon_launch_at?->toDateString(),
                'cta_label' => $settings->coming_soon_cta_label,
                'cta_url' => $settings->coming_soon_cta_url,
            ],
        ])->toResponse($request);

        // 503, not 200 — search engines are explicitly told not to
        // index/replace existing rankings with a temporary placeholder
        // (the `noindex` meta tag above is necessary but not sufficient
        // on its own; the HTTP layer is what search engines actually key
        // "temporarily unavailable" off of). Set via the headers bag
        // rather than Illuminate\Http\Response::header() — toResponse()'s
        // contract only guarantees the Symfony base Response type, which
        // doesn't have that convenience method.
        $response->setStatusCode(503);
        $response->headers->set('Retry-After', '3600');

        return $response;
    }
}
