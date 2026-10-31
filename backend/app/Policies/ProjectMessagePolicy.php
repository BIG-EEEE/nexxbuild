<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectMessage;
use App\Models\User;

class ProjectMessagePolicy
{
    public function view(User $user, ProjectMessage $message): bool
    {
        if ($user->can('manage-all-projects') || $message->project->isAssignedTo($user)) {
            return true;
        }

        return $user->isClient() && $user->client_id === $message->project->client_id;
    }

    public function createOn(User $user, Project $project): bool
    {
        if ($user->can('manage-all-projects') || $project->isAssignedTo($user)) {
            return true;
        }

        return $user->isClient() && $user->client_id === $project->client_id;
    }
}
