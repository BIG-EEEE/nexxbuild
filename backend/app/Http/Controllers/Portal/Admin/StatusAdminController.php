<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\StatusService;
use App\Services\Status\StatusReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Super-Admin status administration (M14) — reuses PortalLayout, the
 * `manage-settings` permission (route-gated, same boundary as every other
 * platform-identity setting), and SiteSetting for configuration. Never a
 * second admin shell.
 */
class StatusAdminController extends Controller
{
    public function index(StatusReportService $report): Response
    {
        $services = StatusService::query()->ordered()->with('observations')->get();

        return Inertia::render('Portal/Admin/Status/Index', [
            'settings' => SiteSetting::current()->only([
                'status_page_enabled', 'docs_url',
                'status_support_title', 'status_support_description', 'status_support_link',
            ]),
            'services' => $services->map(fn (StatusService $service) => [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
                'description' => $service->description,
                'internal_key' => $service->internal_key,
                'is_public' => $service->is_public,
                'sort_order' => $service->sort_order,
                'current_status' => $report->currentStatus($service),
                'observation_count' => $service->observations->count(),
            ]),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorize('update', SiteSetting::current());

        $validated = $request->validate([
            'status_page_enabled' => ['boolean'],
            'docs_url' => ['nullable', 'url', 'max:255'],
            'status_support_title' => ['nullable', 'string', 'max:120'],
            'status_support_description' => ['nullable', 'string', 'max:255'],
            'status_support_link' => ['nullable', 'string', 'max:255'],
        ]);

        SiteSetting::current()->update($validated);

        return back()->with('success', 'Status page settings updated.');
    }

    public function updateService(Request $request, StatusService $service): RedirectResponse
    {
        $this->authorize('update', SiteSetting::current());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'is_public' => ['boolean'],
            'sort_order' => ['integer', 'min:0'],
        ]);

        $service->update($validated);

        return back()->with('success', 'Service updated.');
    }
}
