<?php

namespace App\Http\Controllers\Portal\Client;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectRead;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A client's operational view of their own project(s) — deliberately a
 * narrow field allow-list (M8 §7/§35), never the raw case-study/internal
 * columns the admin edit screen works with. `budget`, `internal_notes`,
 * `strategy`, and the `is_public`/`published_at` case-study flags never
 * leave the server for this audience.
 */
class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isClient(), 403);

        $clientId = $request->user()->client_id;

        return Inertia::render('Portal/Client/Projects/Index', [
            'projects' => Project::query()
                ->where('client_id', $clientId)
                ->orderBy('status')
                ->orderByDesc('id')
                ->get(['id', 'slug', 'name', 'status', 'summary', 'start_date', 'end_date']),
        ]);
    }

    public function show(Request $request, Project $project): Response
    {
        $this->authorize('viewAsClient', $project);

        ProjectRead::markRead($project, $request->user());

        $project->load([
            'milestones' => fn ($query) => $query->clientVisible()->ordered()->with(['approvals.user:id,name']),
            'requests' => fn ($query) => $query->with('requester:id,name'),
            'messages' => fn ($query) => $query->with('author:id,name'),
            'activities' => fn ($query) => $query->limit(30)->with('causer:id,name'),
            'files' => fn ($query) => $query->clientVisible()->with('uploader:id,name'),
        ]);

        return Inertia::render('Portal/Client/Projects/Show', [
            'project' => [
                'id' => $project->id,
                'slug' => $project->slug,
                'name' => $project->name,
                'status' => $project->status,
                'summary' => $project->summary,
                'start_date' => $project->start_date,
                'end_date' => $project->end_date,
                'milestones' => $project->milestones,
                'requests' => $project->requests,
                'messages' => $project->messages,
                'activities' => $project->activities,
                'files' => $project->files,
            ],
        ]);
    }
}
