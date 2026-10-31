<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache policy for the public API. Successful reads may be cached briefly by the frontend and any
 * proxy; the frontend's own tag revalidation (signed hook) is the fast path, this is the safety net.
 * Errors, including the 404 that hides unpublished records, are never cached.
 */
class ApiCacheHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethodSafe() && $response->getStatusCode() === 200) {
            $response->headers->set('Cache-Control', 'public, max-age=60, s-maxage=300, stale-while-revalidate=600');
        } else {
            $response->headers->set('Cache-Control', 'no-store');
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
