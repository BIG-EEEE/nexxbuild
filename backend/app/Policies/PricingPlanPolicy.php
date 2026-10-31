<?php

namespace App\Policies;

use App\Models\PricingPlan;
use App\Models\User;

class PricingPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, PricingPlan $pricingPlan): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, PricingPlan $pricingPlan): bool
    {
        return $user->can('manage-website');
    }
}
