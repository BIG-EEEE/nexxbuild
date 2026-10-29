<?php

namespace App\Policies;

use App\Models\PricingSetting;
use App\Models\User;

class PricingSettingPolicy
{
    public function view(User $user): bool
    {
        return $user->can('manage-settings');
    }

    public function update(User $user, PricingSetting $pricingSetting): bool
    {
        return $user->can('manage-settings');
    }
}
