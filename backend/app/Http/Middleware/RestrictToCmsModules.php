<?php

namespace App\Http\Middleware;

use App\Support\Cms\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Headless mode only (config/cms.php): every admin-portal page that is not part of NexxBuild's CMS
 * answers 404, for every user including a Super Admin. It runs before authentication, so a
 * visitor learns nothing about which modules exist behind the login.
 */
class RestrictToCmsModules
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('cms.headless') && ! Modules::allows($request->path())) {
            abort(404);
        }

        return $next($request);
    }
}
