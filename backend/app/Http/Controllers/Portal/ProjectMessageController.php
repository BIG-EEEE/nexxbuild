<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreProjectMessageRequest;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;

/**
 * Shared between the admin and client portals — a message is authorized
 * per-project via ProjectMessagePolicy::createOn (staff with
 * manage-all-projects, or the client who owns the project), so one
 * controller serves both instead of duplicating the same write path.
 */
class ProjectMessageController extends Controller
{
    public function store(StoreProjectMessageRequest $request, Project $project): RedirectResponse
    {
        $message = $project->messages()->create([
            'project_request_id' => $request->validated('project_request_id'),
            'author_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        ProjectActivity::record(
            project: $project,
            type: ProjectActivity::MESSAGE_POSTED,
            description: 'New message posted.',
            causer: $request->user(),
            subject: $message,
        );

        $recipients = $request->user()->isClient()
            ? User::role(['Super Admin', 'Admin', 'Project Manager'])->get()
            : $project->client?->users;

        if ($recipients && $recipients->isNotEmpty()) {
            Notification::send($recipients, new NewMessageNotification($message));
        }

        return back()->with('success', 'Message sent.');
    }
}
