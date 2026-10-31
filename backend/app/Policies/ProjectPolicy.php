<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, Project $project): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, Project $project): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->can('manage-website');
    }

    /**
     * A client user may view their own project's operational workspace
     * (M8) — deliberately separate from `view` above, which governs the
     * case-study/admin edit screen and stays `manage-website`-gated.
     */
    public function viewAsClient(User $user, Project $project): bool
    {
        return $user->isClient()
            && $user->client_id !== null
            && $user->client_id === $project->client_id;
    }

    /**
     * Staff management of a project's operational data — milestones,
     * requests, files, activity, client assignment, status. Gated by
     * `manage-all-projects` (Super Admin/Admin/Project Manager), distinct
     * from `manage-website`'s case-study-content scope.
     */
    public function manageOperations(User $user, Project $project): bool
    {
        return $user->can('manage-all-projects');
    }

    /**
     * The read side of the M9 operational workspace — everyone who can
     * `manageOperations`, plus a Developer who's actually on the project's
     * team. This is what makes the Developer role's portal usable without
     * handing Developer the `manage-all-projects` permission (M9 §4): they
     * see their own assigned projects only, never the whole book of work.
     */
    public function viewOperations(User $user, Project $project): bool
    {
        return $user->can('manage-all-projects') || $project->isAssignedTo($user);
    }
}
