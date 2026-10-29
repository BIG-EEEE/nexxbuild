<?php

namespace App\Policies;

use App\Models\MarqueeImage;
use App\Models\User;

class MarqueeImagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, MarqueeImage $marqueeImage): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, MarqueeImage $marqueeImage): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, MarqueeImage $marqueeImage): bool
    {
        return $user->can('manage-website');
    }
}
