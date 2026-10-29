<?php

namespace App\Policies;

use App\Models\PricingFeature;
use App\Models\User;

class PricingFeaturePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, PricingFeature $pricingFeature): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, PricingFeature $pricingFeature): bool
    {
        return $user->can('manage-website');
    }
}
