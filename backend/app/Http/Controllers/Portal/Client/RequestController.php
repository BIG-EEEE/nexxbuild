<?php

namespace App\Http\Controllers\Portal\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreProjectRequestRequest;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectRequest as ProjectRequestModel;
use App\Models\User;
use App\Notifications\NewRequestNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class RequestController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isClient(), 403);

        $clientId = $request->user()->client_id;

        return Inertia::render('Portal/Client/Requests/Index', [
            'requests' => ProjectRequestModel::query()
                ->whereHas('project', fn ($query) => $query->where('client_id', $clientId))
                ->with('project:id,name,slug,client_id')
                ->latest()
                ->get(),
        ]);
    }

    public function show(Request $request, ProjectRequestModel $project_request): Response
    {
        $this->authorize('view', $project_request);

        return Inertia::render('Portal/Client/Requests/Show', [
            'request' => $project_request->load([
                'project:id,name,slug,client_id',
                'messages.author:id,name',
            ]),
        ]);
    }

    public function store(StoreProjectRequestRequest $request, Project $project): RedirectResponse
    {
        $projectRequest = $project->requests()->create([
            ...$request->validated(),
            'requested_by' => $request->user()->id,
        ]);

        ProjectActivity::record(
            project: $project,
            type: ProjectActivity::REQUEST_SUBMITTED,
            description: "Request submitted: \"{$projectRequest->title}\"",
            causer: $request->user(),
            subject: $projectRequest,
        );

        $staff = User::role(['Super Admin', 'Admin', 'Project Manager'])->get();
        if ($staff->isNotEmpty()) {
            Notification::send($staff, new NewRequestNotification($projectRequest));
        }

        return back()->with('success', 'Request submitted.');
    }
}
