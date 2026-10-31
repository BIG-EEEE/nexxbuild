<?php

namespace App\Http\Middleware;

use App\Support\Demo\DemoMode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks state-changing requests to the routes listed in
 * config('demo.blocked_routes') whenever DemoMode::enabled() is true.
 * GET/HEAD requests are always allowed through — browsing every admin
 * screen is the point of the demo; this only stops the destructive or
 * credential-changing submit itself, server-side, regardless of what the
 * frontend does or doesn't hide.
 *
 * A no-op on every normal customer install (DEMO_MODE unset), so this
 * never changes real-product behavior.
 */
class RestrictDemoActions
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! DemoMode::enabled()) {
            return $next($request);
        }

        if (in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $name = $request->route()?->getName();

        if ($name && Str::is(config('demo.blocked_routes', []), $name)) {
            return back()->with('error', config('demo.blocked_message'));
        }

        return $next($request);
    }
}
