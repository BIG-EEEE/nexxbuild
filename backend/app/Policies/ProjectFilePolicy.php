<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectFile;
use App\Models\User;

class ProjectFilePolicy
{
    public function view(User $user, ProjectFile $file): bool
    {
        if ($user->can('manage-all-projects') || $file->project->isAssignedTo($user)) {
            return true;
        }

        return $user->isClient()
            && $user->client_id === $file->project->client_id
            && $file->client_visible;
    }

    /**
     * Assigned staff can upload deliverables/drafts to their own project
     * (M9 §4/§10) — deletion stays with `manage-all-projects` below, so an
     * accidental removal always requires the wider operational role.
     */
    public function createOn(User $user, Project $project): bool
    {
        return $user->can('manage-all-projects') || $project->isAssignedTo($user);
    }

    public function delete(User $user, ProjectFile $file): bool
    {
        return $user->can('manage-all-projects');
    }
}
