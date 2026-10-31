<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\InstallationState;
use App\Services\Platform\SystemReadinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The readiness checklist and the activation step (M14 follow-up) — a
 * distinct, later action than the installer's `installed_at`. Activating
 * never gates access to anything; it is a record that a Super Admin
 * reviewed the checklist and confirmed the deployment is genuinely ready,
 * surfaced as a banner elsewhere rather than enforced by middleware (no
 * DRM, per the brief).
 */
class PlatformController extends Controller
{
    /**
     * The Platform hub (M14 follow-up) — an information-architecture
     * layer over readiness/health/license, matching the Website Manager
     * hub pattern rather than adding three separate nav entries.
     */
    public function hub(): Response
    {
        return Inertia::render('Portal/Admin/Platform/Index', [
            'isReady' => app(SystemReadinessService::class)->isReady(),
            'isActivated' => InstallationState::isActivated(),
        ]);
    }

    public function index(Request $request, SystemReadinessService $readiness): Response
    {
        $state = InstallationState::current();

        return Inertia::render('Portal/Admin/Platform/Readiness', [
            'checklist' => $readiness->checklist(),
            'isReady' => $readiness->isReady(),
            'isActivated' => InstallationState::isActivated(),
            'activatedAt' => $state?->activated_at,
            'activatedBy' => $state?->activatedBy?->name,
        ]);
    }

    public function activate(Request $request): RedirectResponse
    {
        $state = InstallationState::current();

        abort_unless($state !== null, 404);

        $state->update([
            'activated_at' => now(),
            'activated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Platform marked as activated.');
    }
}
