<?php

namespace App\Policies;

use App\Models\HomepageSetting;
use App\Models\User;

class HomepageSettingPolicy
{
    public function view(User $user): bool
    {
        return $user->can('manage-settings');
    }

    public function update(User $user, HomepageSetting $homepageSetting): bool
    {
        return $user->can('manage-settings');
    }
}
