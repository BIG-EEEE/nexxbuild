<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectAssignmentRequest;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectAssignment;
use App\Notifications\ProjectAssignedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;

/**
 * "Who is working on this?" (M9 §5) — lightweight team assignment, not
 * resource planning. Management stays with `manage-all-projects`
 * (ProjectAssignmentPolicy); Developers only ever read this list via the
 * project workspace they can already reach once assigned.
 */
class ProjectAssignmentController extends Controller
{
    public function store(StoreProjectAssignmentRequest $request, Project $project): RedirectResponse
    {
        $assignment = $project->assignments()->create([
            ...$request->validated(),
            'assigned_by' => $request->user()->id,
        ]);

        $assignment->loadMissing('user:id,name');

        ProjectActivity::record(
            project: $project,
            type: ProjectActivity::STAFF_ASSIGNED,
            description: "{$assignment->user->name} joined the project team as {$assignment->role->label()}.",
            causer: $request->user(),
            subject: $assignment,
        );

        Notification::send($assignment->user, new ProjectAssignedNotification($project));

        return back()->with('success', 'Team member assigned.');
    }

    public function destroy(Project $project, ProjectAssignment $assignment): RedirectResponse
    {
        $this->authorize('manage', [ProjectAssignment::class, $project]);

        abort_unless($assignment->project_id === $project->id, 404);

        $assignment->loadMissing('user:id,name');
        $name = $assignment->user->name;

        $assignment->delete();

        ProjectActivity::record(
            project: $project,
            type: ProjectActivity::STAFF_REMOVED,
            description: "{$name} was removed from the project team.",
            causer: request()->user(),
        );

        return back()->with('success', 'Team member removed.');
    }
}
