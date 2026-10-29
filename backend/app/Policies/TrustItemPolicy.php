<?php

namespace App\Policies;

use App\Models\TrustItem;
use App\Models\User;

class TrustItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-settings');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-settings');
    }

    public function update(User $user, TrustItem $trustItem): bool
    {
        return $user->can('manage-settings');
    }

    public function delete(User $user, TrustItem $trustItem): bool
    {
        return $user->can('manage-settings');
    }
}
