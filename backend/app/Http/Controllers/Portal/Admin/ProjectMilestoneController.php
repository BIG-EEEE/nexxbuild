<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Enums\MilestoneStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectMilestoneRequest;
use App\Http\Requests\Admin\UpdateProjectMilestoneRequest;
use App\Http\Requests\Admin\UpdateProjectMilestoneStatusRequest;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectMilestone;
use App\Notifications\ApprovalRequestedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class ProjectMilestoneController extends Controller
{
    public function store(StoreProjectMilestoneRequest $request, Project $project): RedirectResponse
    {
        $order = $project->milestones()->max('order') + 1;

        $milestone = $project->milestones()->create([...$request->validated(), 'order' => $order]);

        ProjectActivity::record(
            project: $project,
            type: ProjectActivity::MILESTONE_CREATED,
            description: "Milestone \"{$milestone->title}\" added.",
            causer: $request->user(),
            subject: $milestone,
        );

        $this->notifyIfApprovalNeeded($milestone, $project);

        return back()->with('success', 'Milestone added.');
    }

    /**
     * Both `{project}` and `{milestone}` are declared here even though only
     * `$milestone` is used — the nested route has two URI segments, and
     * Laravel's implicit route-model-binding needs every one bound to a
     * same-named parameter or it mis-resolves the rest positionally.
     */
    public function update(UpdateProjectMilestoneRequest $request, Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        $previousStatus = $milestone->status;
        $wasAwaitingApproval = $milestone->requires_client_approval;

        $milestone->update($request->validated());

        if ($previousStatus !== $milestone->status) {
            $type = $milestone->status === MilestoneStatus::Complete
                ? ProjectActivity::MILESTONE_COMPLETED
                : ProjectActivity::MILESTONE_STATUS_CHANGED;

            ProjectActivity::record(
                project: $project,
                type: $type,
                description: "\"{$milestone->title}\" is now {$milestone->status->label()}.",
                causer: $request->user(),
                subject: $milestone,
            );
        }

        if (! $wasAwaitingApproval) {
            $this->notifyIfApprovalNeeded($milestone, $project);
        }

        return back()->with('success', 'Milestone updated.');
    }

    /**
     * The Developer-reachable counterpart to `update` (M9 §4) — status
     * only, no reordering/rewriting the rest of the milestone.
     */
    public function updateStatus(UpdateProjectMilestoneStatusRequest $request, Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        $previousStatus = $milestone->status;
        $wasAwaitingApproval = $milestone->requires_client_approval;
        $status = MilestoneStatus::from($request->validated('status'));

        $milestone->update([
            'status' => $status,
            'completed_date' => $status === MilestoneStatus::Complete
                ? ($milestone->completed_date ?? now())
                : $milestone->completed_date,
        ]);

        if ($previousStatus !== $milestone->status) {
            $type = $milestone->status === MilestoneStatus::Complete
                ? ProjectActivity::MILESTONE_COMPLETED
                : ProjectActivity::MILESTONE_STATUS_CHANGED;

            ProjectActivity::record(
                project: $project,
                type: $type,
                description: "\"{$milestone->title}\" is now {$milestone->status->label()}.",
                causer: $request->user(),
                subject: $milestone,
            );
        }

        if (! $wasAwaitingApproval) {
            $this->notifyIfApprovalNeeded($milestone, $project);
        }

        return back()->with('success', 'Milestone updated.');
    }

    public function destroy(Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        $this->authorize('manage', $milestone);

        $milestone->delete();

        return back()->with('success', 'Milestone removed.');
    }

    public function reorder(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('manageOperations', $project);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:project_milestones,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            ProjectMilestone::whereKey($id)->where('project_id', $project->id)->update(['order' => $index]);
        }

        return back();
    }

    private function notifyIfApprovalNeeded(ProjectMilestone $milestone, Project $project): void
    {
        if (! $milestone->requires_client_approval || ! $milestone->client_visible) {
            return;
        }

        $recipients = $project->client?->users;

        if ($recipients && $recipients->isNotEmpty()) {
            Notification::send($recipients, new ApprovalRequestedNotification($milestone));
        }
    }
}
