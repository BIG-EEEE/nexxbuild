<?php

namespace App\Policies;

use App\Models\ProjectMilestone;
use App\Models\User;

class ProjectMilestonePolicy
{
    public function view(User $user, ProjectMilestone $milestone): bool
    {
        if ($user->can('manage-all-projects') || $milestone->project->isAssignedTo($user)) {
            return true;
        }

        return $user->isClient()
            && $user->client_id === $milestone->project->client_id
            && $milestone->client_visible;
    }

    public function manage(User $user, ProjectMilestone $milestone): bool
    {
        return $user->can('manage-all-projects');
    }

    /**
     * A narrower ability than `manage` — moving a milestone through its
     * statuses is the "operational information they are responsible for"
     * a Developer should be able to update (M9 §4), without also handing
     * them the create/delete/reorder/due-date-editing that stays with
     * whoever manages the engagement.
     */
    public function updateStatus(User $user, ProjectMilestone $milestone): bool
    {
        return $user->can('manage-all-projects') || $milestone->project->isAssignedTo($user);
    }

    /**
     * The client acting on a milestone that requires their approval —
     * server-side enforcement of M8 §12: only their own project, only a
     * milestone actually flagged as needing it.
     */
    public function approve(User $user, ProjectMilestone $milestone): bool
    {
        return $user->isClient()
            && $user->client_id === $milestone->project->client_id
            && $milestone->client_visible
            && $milestone->requires_client_approval;
    }
}
