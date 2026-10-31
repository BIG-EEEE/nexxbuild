<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectRequest;
use App\Models\User;

class ProjectRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-all-projects');
    }

    public function view(User $user, ProjectRequest $request): bool
    {
        if ($user->can('manage-all-projects') || $request->project->isAssignedTo($user)) {
            return true;
        }

        return $user->isClient() && $user->client_id === $request->project->client_id;
    }

    public function createOn(User $user, Project $project): bool
    {
        return $user->isClient() && $user->client_id === $project->client_id;
    }

    /**
     * Triage (status/priority/assignment) — `manage-all-projects` holders
     * on any project, or a Developer on a request that belongs to a
     * project they're actually assigned to (M9 §4).
     */
    public function manage(User $user, ProjectRequest $request): bool
    {
        return $user->can('manage-all-projects') || $request->project->isAssignedTo($user);
    }
}
