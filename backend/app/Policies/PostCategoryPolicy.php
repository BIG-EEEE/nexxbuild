<?php

namespace App\Policies;

use App\Models\PostCategory;
use App\Models\User;

class PostCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, PostCategory $postCategory): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, PostCategory $postCategory): bool
    {
        return $user->can('manage-website');
    }
}
