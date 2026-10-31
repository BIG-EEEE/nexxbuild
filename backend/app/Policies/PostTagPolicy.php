<?php

namespace App\Policies;

use App\Models\PostTag;
use App\Models\User;

class PostTagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, PostTag $postTag): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, PostTag $postTag): bool
    {
        return $user->can('manage-website');
    }
}
