<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Services\Installation\InstallationService;
use App\Services\Media\MediaCapabilityService;
use App\Services\Status\HealthCheckService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The authenticated, deeper counterpart to the public /status page (M14
 * follow-up) — reuses the exact same HealthCheckService (no second set of
 * checks to drift out of sync), plus the installer's own server-capability
 * checks so an admin can re-run "would this still pass the installer"
 * after a server migration, PHP upgrade, etc.
 */
class SystemHealthController extends Controller
{
    public function index(HealthCheckService $health, InstallationService $installation, MediaCapabilityService $media): Response
    {
        return Inertia::render('Portal/Admin/Platform/SystemHealth', [
            'checks' => $health->runAll(),
            'schedulerDiagnostics' => $health->schedulerDiagnostics(),
            'serverRequirements' => $installation->checkRequirements(),
            'mediaCapabilities' => $media->report(),
            'appVersion' => config('app.version'),
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'environment' => config('app.env'),
            'debug' => (bool) config('app.debug'),
        ]);
    }
}
