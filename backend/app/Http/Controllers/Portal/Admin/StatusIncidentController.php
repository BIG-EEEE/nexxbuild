<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\SiteSetting;
use App\Models\StatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatusIncidentController extends Controller
{
    public function index(): Response
    {
        $this->authorize('view', SiteSetting::current());

        return Inertia::render('Portal/Admin/Status/Incidents', [
            'incidents' => Incident::query()
                ->with(['services:id,name', 'updates.author:id,name'])
                ->latest('started_at')
                ->get(),
            'services' => StatusService::query()->ordered()->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('update', SiteSetting::current());

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'status' => ['required', 'in:investigating,identified,monitoring,resolved'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_public' => ['boolean'],
            'started_at' => ['required', 'date'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', 'exists:status_services,id'],
        ]);

        $incident = Incident::create([
            ...collect($validated)->except('service_ids')->all(),
            'resolved_at' => $validated['status'] === 'resolved' ? now() : null,
            'created_by' => $request->user()->id,
        ]);

        $incident->services()->sync($validated['service_ids'] ?? []);

        IncidentUpdate::create([
            'status_incident_id' => $incident->id,
            'status' => $validated['status'],
            'message' => $validated['description'] ?? 'Incident opened.',
            'author_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Incident created.');
    }

    public function addUpdate(Request $request, Incident $incident): RedirectResponse
    {
        $this->authorize('update', SiteSetting::current());

        $validated = $request->validate([
            'status' => ['required', 'in:investigating,identified,monitoring,resolved'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $incident->update([
            'status' => $validated['status'],
            'resolved_at' => $validated['status'] === 'resolved' ? now() : null,
        ]);

        IncidentUpdate::create([
            'status_incident_id' => $incident->id,
            'status' => $validated['status'],
            'message' => $validated['message'],
            'author_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Incident updated.');
    }

    public function destroy(Incident $incident): RedirectResponse
    {
        $this->authorize('update', SiteSetting::current());

        $incident->delete();

        return back()->with('success', 'Incident deleted.');
    }
}
