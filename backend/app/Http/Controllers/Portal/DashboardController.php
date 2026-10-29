<?php

namespace App\Http\Controllers\Portal;

use App\Enums\InquiryStatus;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\FormSubmission;
use App\Models\Order;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectMilestone;
use App\Models\ProjectRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        if ($user->isClient()) {
            return $this->clientDashboard($user);
        }

        // `manage-settings` is Super-Admin-only in the seeded permission
        // set (RolePermissionSeeder) — used here rather than a hardcoded
        // role-name check (M10 §11) as the boundary for the executive
        // view, consistent with it already gating platform-identity
        // settings elsewhere in this app.
        if ($user->can('manage-settings')) {
            return $this->executiveDashboard($user);
        }

        return $this->staffDashboard($user);
    }

    /**
     * "Can I understand the state of my agency in a few seconds?" (M10
     * §4) — every figure below is a real aggregate query against existing
     * tables, never a fabricated metric. No revenue/financial figures:
     * this app has no transaction data to report one from.
     */
    private function executiveDashboard(User $user): Response
    {
        $inquiryCounts = ContactSubmission::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $inquiryPipeline = collect(InquiryStatus::cases())->map(fn (InquiryStatus $status) => [
            'status' => $status->value,
            'label' => $status->label(),
            'count' => (int) ($inquiryCounts[$status->value] ?? 0),
        ]);

        $activeProjects = Project::query()
            ->whereNotIn('status', [ProjectStatus::Completed->value, ProjectStatus::Archived->value, ProjectStatus::Cancelled->value])
            ->with('client:id,name')
            ->withCount([
                'requests as open_requests_count' => fn ($query) => $query->whereIn('status', ['open', 'in_progress', 'awaiting_client']),
            ])
            ->orderByDesc('updated_at')
            ->get(['id', 'slug', 'name', 'status', 'client_id', 'updated_at']);

        return Inertia::render('Portal/ExecutiveDashboard', [
            'overview' => [
                'newInquiries' => (int) ($inquiryCounts[InquiryStatus::New->value] ?? 0),
                'openRequests' => ProjectRequest::query()->whereIn('status', ['open', 'in_progress', 'awaiting_client'])->count(),
                'activeProjects' => $activeProjects->count(),
                'pendingApprovals' => ProjectMilestone::query()
                    ->where('status', 'review')
                    ->where('requires_client_approval', true)
                    ->count(),
                'activeClients' => Client::query()
                    ->whereHas('projects', fn ($query) => $query->whereNotIn('status', [
                        ProjectStatus::Completed->value, ProjectStatus::Archived->value, ProjectStatus::Cancelled->value,
                    ]))
                    ->count(),
                'completedProjects' => Project::query()->where('status', ProjectStatus::Completed->value)->count(),
            ],
            'inquiryPipeline' => $inquiryPipeline,
            'projectsRequiringAttention' => $activeProjects
                ->filter(fn (Project $project) => $project->getAttribute('open_requests_count') > 0)
                ->take(6)
                ->values(),
            'activeProjects' => $activeProjects->take(6)->values(),
            'upcomingMilestones' => ProjectMilestone::query()
                ->whereNotIn('status', ['complete', 'blocked'])
                ->whereNotNull('due_date')
                ->with('project:id,name,slug')
                ->orderBy('due_date')
                ->limit(6)
                ->get(),
            'milestonesAwaitingApproval' => ProjectMilestone::query()
                ->where('status', 'review')
                ->where('requires_client_approval', true)
                ->with('project:id,name,slug')
                ->latest('updated_at')
                ->limit(6)
                ->get(),
            'openRequests' => ProjectRequest::query()
                ->whereIn('status', ['open', 'in_progress', 'awaiting_client'])
                ->with(['project:id,name,slug,client_id', 'project.client:id,name'])
                ->latest()
                ->limit(6)
                ->get(),
            'recentlyCompletedProjects' => Project::query()
                ->where('status', ProjectStatus::Completed->value)
                ->with('client:id,name')
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get(['id', 'slug', 'name', 'client_id', 'updated_at']),
            'recentActivity' => ProjectActivity::query()
                ->with(['project:id,name,slug', 'causer:id,name'])
                ->latest()
                ->limit(10)
                ->get(),
            'canCreateProjects' => $user->can('create-projects'),
            'canManageClients' => $user->can('manage-clients'),
            'canViewClients' => $user->can('view-clients'),
            'canManageWebsite' => $user->can('manage-website'),
            'canManageTeam' => $user->can('manage-users'),
        ]);
    }

    /**
     * "What needs attention / what's active / what happened recently" for
     * staff — same real-data-only principle as the client dashboard (M8
     * §6), scoped to whichever of these areas the signed-in role can
     * actually see. "My work" always renders (M9 §7) since it's scoped to
     * the signed-in user's own assignments, not a permission — it's the
     * one section a Developer, who holds neither `manage-all-projects` nor
     * `view-clients`, genuinely has.
     *
     * `activeProjects`/`upcomingMilestones`/`recentActivity` are gated on
     * `manage-all-projects` rather than `manage-website` — the latter is a
     * case-study-content permission, and a Project Manager (who has
     * `manage-all-projects` but not `manage-website`) is exactly the
     * person who needs this operational view.
     */
    private function staffDashboard(User $user): Response
    {
        $canManageProjects = $user->can('manage-all-projects');
        $canViewClients = $user->can('view-clients');
        $assignedProjectIds = $user->assignedProjects()->pluck('projects.id');

        return Inertia::render('Portal/Dashboard', [
            'roles' => $user->getRoleNames(),
            'myWork' => [
                'assignedProjectsCount' => $assignedProjectIds->count(),
                'activeMilestonesCount' => ProjectMilestone::query()
                    ->whereIn('project_id', $assignedProjectIds)
                    ->whereNotIn('status', ['complete', 'blocked'])
                    ->count(),
                'openRequestsCount' => ProjectRequest::query()
                    ->whereIn('project_id', $assignedProjectIds)
                    ->whereIn('status', ['open', 'in_progress', 'awaiting_client'])
                    ->count(),
            ],
            'openRequests' => $canManageProjects
                ? ProjectRequest::query()
                    ->whereIn('status', ['open', 'in_progress'])
                    ->with(['project:id,name,slug,client_id', 'project.client:id,name'])
                    ->latest()
                    ->limit(5)
                    ->get()
                : null,
            'openRequestsCount' => $canManageProjects
                ? ProjectRequest::query()->whereIn('status', ['open', 'in_progress'])->count()
                : null,
            'pendingInquiries' => $canViewClients
                ? ContactSubmission::query()->whereNull('handled_at')->latest()->limit(5)->get()
                : null,
            'pendingInquiriesCount' => $canViewClients
                ? ContactSubmission::query()->whereNull('handled_at')->count()
                : null,
            'recentlyConvertedClients' => $canViewClients
                ? ContactSubmission::query()
                    ->whereNotNull('converted_client_id')
                    ->with('convertedClient:id,name')
                    ->latest('updated_at')
                    ->limit(5)
                    ->get()
                : null,
            'activeProjects' => $canManageProjects
                ? Project::query()
                    ->whereIn('status', [
                        ProjectStatus::Planning->value,
                        ProjectStatus::Active->value,
                        ProjectStatus::Review->value,
                        ProjectStatus::ClientApproval->value,
                    ])
                    ->with('client:id,name')
                    ->orderByDesc('updated_at')
                    ->limit(6)
                    ->get(['id', 'slug', 'name', 'status', 'client_id', 'updated_at'])
                : null,
            'upcomingMilestones' => $canManageProjects
                ? ProjectMilestone::query()
                    ->whereNotIn('status', ['complete', 'blocked'])
                    ->whereNotNull('due_date')
                    ->with('project:id,name,slug')
                    ->orderBy('due_date')
                    ->limit(6)
                    ->get()
                : null,
            'recentActivity' => $canManageProjects
                ? ProjectActivity::query()
                    ->with(['project:id,name,slug', 'causer:id,name'])
                    ->latest()
                    ->limit(8)
                    ->get()
                : null,
        ]);
    }

    /**
     * "What am I working on / what needs my attention / what happened
     * recently / what can I do next" (M8 §6) — no manufactured metrics,
     * just the client's real projects and their real recent activity.
     */
    private function clientDashboard(User $user): Response
    {
        $projects = Project::query()
            ->where('client_id', $user->client_id)
            ->with([
                'milestones' => fn ($query) => $query->clientVisible()->ordered(),
                'requests' => fn ($query) => $query->latest()->limit(5),
                'activities' => fn ($query) => $query->latest()->limit(8)->with('causer:id,name'),
            ])
            ->orderByDesc('id')
            ->get(['id', 'slug', 'name', 'status', 'summary']);

        $milestones = $projects->flatMap->milestones;

        return Inertia::render('Portal/Client/Dashboard', [
            'projects' => $projects,
            // Real aggregates only (M8 §6) — every number here is a plain
            // count over the client's own records, nothing derived or
            // estimated.
            'insights' => [
                'active_projects' => $projects->whereNotIn('status', ['completed', 'archived', 'cancelled'])->count(),
                'milestones_complete' => $milestones->where('status', 'complete')->count(),
                'milestones_total' => $milestones->count(),
                'orders' => Order::query()->where('client_id', $user->client_id)->count(),
                'project_submissions' => FormSubmission::query()->where('client_id', $user->client_id)->count(),
            ],
        ]);
    }
}
