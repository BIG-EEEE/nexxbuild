<?php

namespace App\Http\Controllers\Portal\Client;

use App\Enums\MilestoneApprovalAction;
use App\Enums\MilestoneStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\MilestoneApprovalActionRequest;
use App\Models\ProjectActivity;
use App\Models\ProjectMilestone;
use Illuminate\Http\RedirectResponse;

/**
 * The client approval flow (M8 §12) — authorization is entirely
 * server-side via ProjectMilestonePolicy::approve (own project, milestone
 * actually flagged as needing it), and every action is recorded as an
 * immutable MilestoneApproval row plus a project activity entry.
 */
class MilestoneApprovalController extends Controller
{
    public function store(MilestoneApprovalActionRequest $request, ProjectMilestone $milestone): RedirectResponse
    {
        $action = MilestoneApprovalAction::from($request->validated('action'));

        $milestone->approvals()->create([
            'user_id' => $request->user()->id,
            'action' => $action->value,
            'comment' => $request->validated('comment'),
        ]);

        $milestone->update([
            'status' => $action === MilestoneApprovalAction::Approved
                ? MilestoneStatus::Approved->value
                : MilestoneStatus::InProgress->value,
        ]);

        ProjectActivity::record(
            project: $milestone->project,
            type: $action === MilestoneApprovalAction::Approved
                ? ProjectActivity::MILESTONE_APPROVED
                : ProjectActivity::MILESTONE_CHANGES_REQUESTED,
            description: $action === MilestoneApprovalAction::Approved
                ? "Client approved \"{$milestone->title}\"."
                : "Client requested changes on \"{$milestone->title}\".",
            causer: $request->user(),
            subject: $milestone,
        );

        return back()->with('success', $action === MilestoneApprovalAction::Approved
            ? 'Approved.'
            : 'Change request sent.');
    }
}
