<?php

namespace App\Http\Middleware;

use App\Models\NavigationItem;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Services\Commerce\CartService;
use App\Support\Demo\DemoMode;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * Brand/contact/SEO settings, social links, and navigation are shared
     * globally rather than fetched per-controller (M6 §3/§6/§7) — every
     * public and portal page needs the same three cheap, flat queries, so
     * one place is simpler than duplicating them across every controller
     * action.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // M14 — the installer's own pages go through this same shared
        // middleware (it's appended to the whole `web` group), but a
        // genuinely fresh deploy has no `site_settings`/`users` tables to
        // query yet. Every DB-backed share below fails soft to a value
        // the frontend can render, instead of turning "no database yet"
        // into a 500 on the very page meant to fix that.
        return [
            ...parent::share($request),
            // M17.2 — a single, config-driven flag every layout reads to
            // decide whether to show the "Live Demo" banner. Never
            // hardcoded to a domain (§15): it's true only where an
            // operator explicitly set DEMO_MODE=true.
            'demoMode' => DemoMode::enabled(),
            // NexxBuild headless mode (config/cms.php): the sign-in page offers the team only, and the
            // layouts drop KMD product surfaces that do not exist here.
            'headless' => (bool) config('cms.headless'),
            'frontendUrl' => rtrim((string) config('frontend.site_url'), '/'),
            'auth' => $this->safely(fn () => [
                'user' => $request->user()?->only('id', 'name', 'email'),
                'roles' => $request->user()?->getRoleNames(),
                'permissions' => $request->user()?->getAllPermissions()->pluck('name'),
                'unreadNotifications' => $request->user()?->unreadNotifications()->count() ?? 0,
            ], ['user' => null, 'roles' => [], 'permissions' => [], 'unreadNotifications' => 0]),
            'siteSettings' => $this->safely(fn () => SiteSetting::current(), null),
            'socialLinks' => $this->safely(
                fn () => SocialLink::query()->active()->ordered()->get(['id', 'label', 'url', 'icon']),
                []
            ),
            'navigationItems' => $this->safely(
                fn () => NavigationItem::query()->active()->ordered()->get(['id', 'label', 'href', 'group', 'is_external', 'open_in_new_tab']),
                []
            ),
            // One-time redirect banners (e.g. Checkout's `->with('error', ...)`)
            // — session flash data isn't visible to the frontend unless it's
            // explicitly shared here (M11 §29 graceful-failure banners).
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'submissionId' => fn () => $request->session()->get('submissionId'),
            ],
            // Header cart badge (M11 cart follow-up) — a plain session
            // quantity sum, no query, cheap enough to share on every request.
            'cart' => [
                'count' => fn () => $this->safely(fn () => app(CartService::class)->count(), 0),
            ],
        ];
    }

    /**
     * @template TValue
     *
     * @param  \Closure(): TValue  $callback
     * @param  TValue  $fallback
     * @return TValue
     */
    private function safely(\Closure $callback, mixed $fallback): mixed
    {
        try {
            return $callback();
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
