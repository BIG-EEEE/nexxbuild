<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

/**
 * Same boundary as ServicePolicy/ProjectPolicy (M13 §26) — blog content is
 * a `manage-website` capability, not a separate content-role system.
 * Developers and Clients hold neither permission today, so they get
 * nothing here without a second gate having to be invented.
 */
class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, Post $post): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, Post $post): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->can('manage-website');
    }
}
