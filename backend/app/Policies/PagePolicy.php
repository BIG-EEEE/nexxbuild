<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * Same boundary as PostPolicy/ServicePolicy/ProjectPolicy — page content
 * is a `manage-website` capability, not a separate content-role system.
 */
class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, Page $page): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, Page $page): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->can('manage-website');
    }
}
