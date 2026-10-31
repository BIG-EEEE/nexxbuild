<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Team management stays with whoever can already run project operations
 * (M9 §5) — Super Admin/Admin/Project Manager via `manage-all-projects`.
 * Developers never assign themselves or anyone else; they only ever see
 * the roster through ProjectPolicy::viewOperations.
 */
class ProjectAssignmentPolicy
{
    public function manage(User $user, Project $project): bool
    {
        return $user->can('manage-all-projects');
    }
}
