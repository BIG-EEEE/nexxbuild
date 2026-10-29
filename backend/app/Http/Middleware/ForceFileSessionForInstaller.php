<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * This app's default session/cache store is the database (M0) — which
 * doesn't exist yet on a genuinely fresh deploy. Prepended ahead of the
 * framework's own StartSession middleware (M14), so `/install/*` can
 * boot a session before any database has been configured at all.
 * Everything else is untouched — normal requests never hit this branch.
 */
class ForceFileSessionForInstaller
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('install') || $request->is('install/*')) {
            config([
                'session.driver' => 'file',
                'cache.default' => 'file',
            ]);
        }

        return $next($request);
    }
}
