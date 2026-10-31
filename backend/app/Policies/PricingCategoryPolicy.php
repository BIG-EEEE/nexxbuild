<?php

namespace App\Policies;

use App\Models\PricingCategory;
use App\Models\User;

/**
 * Gated `manage-website`, same tier as Services/Projects/Testimonials/FAQs
 * (M7 §21 judgment call, documented in the M7 report) — pricing content is
 * business content Admins already maintain day-to-day, not a platform-
 * identity concern like branding/navigation.
 */
class PricingCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, PricingCategory $pricingCategory): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, PricingCategory $pricingCategory): bool
    {
        return $user->can('manage-website');
    }
}
