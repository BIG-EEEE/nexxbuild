<?php

use App\Http\Middleware\ApiCacheHeaders;
use App\Http\Middleware\EnsureApplicationIsInstalled;
use App\Http\Middleware\EnsureLicenseIsActive;
use App\Http\Middleware\EnsurePublicSiteIsLaunched;
use App\Http\Middleware\ForceFileSessionForInstaller;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\OpportunisticScheduler;
use App\Http\Middleware\RestrictDemoActions;
use App\Http\Middleware\RestrictToCmsModules;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // M14 — both must run before the framework's own session start and
        // any route-level `auth` middleware. `$middlewarePriority`-based
        // reordering only reorders middleware already present in that list
        // relative to each other; it does not reliably move an unlisted
        // global-group middleware ahead of route-level `auth`. Prepending
        // directly to the `web` group's own middleware array sidesteps
        // that entirely — this literally runs first, before routing (and
        // therefore before any route middleware) happens at all. Without
        // this, an unauthenticated visit to a portal route on a fresh,
        // un-installed deploy hits Authenticate first and redirects to
        // /login instead of /install — exactly the "confusing auth error"
        // the installer exists to prevent.
        // Headless mode: only NexxBuild's CMS pages exist under /portal (App\Support\Cms\Modules). Global,
        // not part of the web group, so a wrong-method request also gets the same 404 instead of the
        // router's 405 (route middleware only runs once a route has matched).
        $middleware->prepend(RestrictToCmsModules::class);

        $middleware->web(prepend: [
            EnsureApplicationIsInstalled::class,
            ForceFileSessionForInstaller::class,
        ]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            EnsurePublicSiteIsLaunched::class,
            EnsureLicenseIsActive::class,
            RestrictDemoActions::class,
        ]);

        // Self-healing fallback for hosts where cron silently never fires
        // `schedule:run` at all — see the class docblock. Last in the
        // stack and terminate()-only, so it never affects routing/auth
        // decisions above and never adds latency to the response itself.
        //
        // Excluded from the `testing` environment specifically (not
        // guarded inside the class itself) — every one of this app's
        // ~970 feature tests dispatches a real web request through the
        // full middleware stack, and without this exclusion each one
        // would trigger a real schedule:run, including unmocked outbound
        // HTTP calls from license:validate/updates:check in whichever
        // test happens to win the lock race first. The class's own unit
        // tests instantiate it directly and call terminate() themselves,
        // so they're unaffected by it never being registered here.
        if (env('APP_ENV') !== 'testing') {
            $middleware->web(append: [
                OpportunisticScheduler::class,
            ]);
        }

        $middleware->alias([
            'permission' => PermissionMiddleware::class,
            'api.cache' => ApiCacheHeaders::class,
        ]);

        // Paystack's webhook POSTs carry no Laravel session/CSRF token —
        // authenticity there is established by verifying the provider's
        // own HMAC signature instead (M11 §19), not by CSRF.
        //
        // `forms/*` (M17's public submit endpoint) is exempted too, always
        // — not just in NexxBuild's headless mode. It needs to be: in
        // headless mode the form lives on the Next.js frontend, a
        // different origin with no Laravel session to source a CSRF
        // token from. (A conditional exemption based on
        // config('cms.headless')/env('CMS_HEADLESS') was tried first and
        // doesn't work here — this closure runs during application
        // configuration, before the container has a bound 'config'
        // service and before Dotenv has loaded .env into the
        // environment, so both read as unset at this point regardless of
        // the real setting.) The endpoint's own honeypot, rate limiting
        // and optional reCAPTCHA are the anti-abuse layer here, same as
        // for an ordinary public lead-gen form — not CSRF, which exists
        // to stop a forged action taken as an already-authenticated
        // user, not an anonymous public submission.
        $middleware->validateCsrfTokens(except: [
            'webhooks/*',
            'forms/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        // The public API answers every missing or unpublished record with the same neutral 404.
        // The framework's default message names the model and the lookup, which would help someone
        // probing for draft slugs.
        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Not found.'], 404);
            }

            return null;
        });

        // PHP itself rejects a request whose body exceeds post_max_size
        // before Laravel's validator ever runs — $_POST/$_FILES come back
        // empty and this exception fires instead. Without this handler the
        // upload UI would just see a confusing "file is required" error
        // for a problem that was actually "file too large."
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $message = 'The upload is larger than this server currently accepts.';

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json(['message' => $message], 413);
            }

            return back()->with('error', $message);
        });
    })->create();
