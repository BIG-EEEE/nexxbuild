<?php

namespace App\Policies;

use App\Models\Technology;
use App\Models\User;

class TechnologyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, Technology $technology): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, Technology $technology): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, Technology $technology): bool
    {
        return $user->can('manage-website');
    }
}
