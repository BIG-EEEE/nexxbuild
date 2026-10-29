<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The M9 §10 operational hub — overview/team/milestones/requests/files/
 * activity for a single project. Reachable by anyone `viewOperations`
 * allows: `manage-all-projects` holders on any project, or a Developer on
 * one they're actually assigned to. Deliberately separate from the
 * manage-website-gated case-study editor (Projects/Form.tsx) — this page
 * never touches is_public/published_at/media/sections/testimonials/SEO.
 */
class ProjectWorkspaceController extends Controller
{
    /**
     * The M10 §26/§27 "Projects" workspace list — operational visibility
     * for `manage-all-projects` holders (Super Admin/Admin/Project
     * Manager), distinct from the manage-website-gated Portfolio/CMS
     * index: every row links into the operational workspace above, never
     * the case-study editor. A Developer never sees this list — their
     * entry point is My Work, scoped to their own assignments only.
     */
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('manage-all-projects'), 403);

        return Inertia::render('Portal/Admin/Projects/OperationsIndex', [
            'projects' => Project::query()
                ->with(['client:id,name', 'assignments.user:id,name'])
                ->withCount([
                    'requests as open_requests_count' => fn ($query) => $query->whereIn('status', ['open', 'in_progress', 'awaiting_client']),
                    'milestones',
                ])
                ->orderByDesc('updated_at')
                ->get(['id', 'slug', 'name', 'status', 'client_id', 'updated_at']),
        ]);
    }

    public function show(Request $request, Project $project): Response
    {
        $this->authorize('viewOperations', $project);

        $project->load([
            'client:id,name',
            'assignments' => fn ($query) => $query->orderBy('created_at'),
            'assignments.user:id,name,email',
            'assignments.assignedBy:id,name',
            'milestones',
            'requests.requester:id,name',
            'requests.assignee:id,name',
            'files.uploader:id,name',
            'activities' => fn ($query) => $query->limit(20),
            'activities.causer:id,name',
        ]);

        return Inertia::render('Portal/Admin/Projects/Workspace', [
            'project' => $project,
            'canManage' => $request->user()->can('manageOperations', $project),
            'canManageWebsite' => $request->user()->can('manage-website'),
            'staff' => User::whereNull('client_id')->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
