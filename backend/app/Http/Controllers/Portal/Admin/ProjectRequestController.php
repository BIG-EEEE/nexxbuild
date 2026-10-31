<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProjectRequestStatusRequest;
use App\Models\ProjectActivity;
use App\Models\ProjectRequest;
use App\Models\User;
use App\Notifications\RequestUpdatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A cross-project triage queue (M8 §23) — staff shouldn't have to open
 * every project individually to see what clients are waiting on.
 */
class ProjectRequestController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', ProjectRequest::class);

        return Inertia::render('Portal/Admin/Requests/Index', [
            'requests' => ProjectRequest::query()
                ->with(['project:id,name,slug,client_id', 'project.client:id,name', 'requester:id,name', 'assignee:id,name'])
                ->latest()
                ->get(),
            'staff' => User::role(['Super Admin', 'Admin', 'Project Manager', 'Developer'])->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(ProjectRequest $project_request): Response
    {
        $this->authorize('view', $project_request);

        return Inertia::render('Portal/Admin/Requests/Show', [
            'request' => $project_request->load([
                'project:id,name,slug,client_id',
                'project.client:id,name',
                'requester:id,name,email',
                'assignee:id,name',
                'messages.author:id,name',
            ]),
            'staff' => User::role(['Super Admin', 'Admin', 'Project Manager', 'Developer'])->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UpdateProjectRequestStatusRequest $request, ProjectRequest $project_request): RedirectResponse
    {
        $statusChanged = $project_request->status->value !== $request->validated('status');

        $project_request->update($request->validated());

        if ($statusChanged) {
            $newStatus = RequestStatus::from($request->validated('status'));

            ProjectActivity::record(
                project: $project_request->project,
                type: ProjectActivity::REQUEST_STATUS_CHANGED,
                description: "\"{$project_request->title}\" marked {$newStatus->label()}.",
                causer: $request->user(),
                subject: $project_request,
            );

            if ($project_request->requester) {
                Notification::send($project_request->requester, new RequestUpdatedNotification($project_request));
            }
        }

        return back()->with('success', 'Request updated.');
    }
}
