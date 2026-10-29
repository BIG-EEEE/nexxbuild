<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectMilestone;
use App\Models\ProjectRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "What is assigned to me?" (M9 §6) — every section here is scoped to the
 * signed-in staff member's own project assignments, never the whole book
 * of work. Real data only, honest empty states, no invented deadlines.
 */
class MyWorkController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_if($user->isClient(), 403);

        $projectIds = $user->assignedProjects()->pluck('projects.id');

        $projects = Project::query()
            ->whereIn('id', $projectIds)
            ->with('client:id,name')
            ->withCount(['milestones', 'requests'])
            ->orderByDesc('updated_at')
            ->get(['id', 'slug', 'name', 'status', 'client_id', 'updated_at']);

        $activeMilestones = ProjectMilestone::query()
            ->whereIn('project_id', $projectIds)
            ->whereNotIn('status', ['complete', 'blocked'])
            ->with('project:id,name,slug')
            ->orderByRaw('due_date is null, due_date')
            ->limit(8)
            ->get();

        $requests = ProjectRequest::query()
            ->whereIn('project_id', $projectIds)
            ->whereIn('status', ['open', 'in_progress', 'awaiting_client'])
            ->with(['project:id,name,slug', 'assignee:id,name'])
            ->latest()
            ->limit(8)
            ->get();

        $activity = ProjectActivity::query()
            ->whereIn('project_id', $projectIds)
            ->with(['project:id,name,slug', 'causer:id,name'])
            ->latest()
            ->limit(10)
            ->get();

        return Inertia::render('Portal/MyWork', [
            'projects' => $projects,
            'activeMilestones' => $activeMilestones,
            'requests' => $requests,
            'activity' => $activity,
        ]);
    }
}
