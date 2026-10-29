<?php

namespace App\Policies;

use App\Models\ProjectCategory;
use App\Models\User;

class ProjectCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, ProjectCategory $projectCategory): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, ProjectCategory $projectCategory): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, ProjectCategory $projectCategory): bool
    {
        return $user->can('manage-website');
    }
}
