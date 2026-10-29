<?php

namespace App\Http\Controllers\Portal\Client;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The client-facing read side of the project-requirements system — a
 * client's own submitted "Start a Project" requests, scoped the same
 * `isClient()` + policy way as ClientRequestController/ClientProjectController.
 */
class ProjectSubmissionController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isClient(), 403);

        $clientId = $request->user()->client_id;

        return Inertia::render('Portal/Client/ProjectSubmissions/Index', [
            'submissions' => FormSubmission::query()
                ->where('client_id', $clientId)
                ->with('form:id,name')
                ->latest()
                ->get()
                ->map(fn (FormSubmission $s) => [
                    'id' => $s->id,
                    'form_name' => $s->form->name,
                    'project_name' => $s->data['project_name'] ?? null,
                    'project_type' => $s->data['project_type'] ?? null,
                    'status' => $s->status,
                    'converted_project_id' => $s->converted_project_id,
                    'created_at' => $s->created_at,
                ]),
        ]);
    }

    public function show(Request $request, FormSubmission $submission): Response
    {
        $this->authorize('viewAsClient', $submission);

        return Inertia::render('Portal/Client/ProjectSubmissions/Show', [
            'form' => $submission->form->load('fields'),
            'submission' => $submission,
        ]);
    }
}
