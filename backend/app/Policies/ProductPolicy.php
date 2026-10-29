<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * Commerce is its own capability (M11 §23) — gated on `manage-products`,
 * already seeded to Super Admin + Admin only, never `manage-website`.
 * Public visibility of an individual product is a separate concern
 * handled by the public controller's own `active()` scope, not this
 * policy — this policy governs the admin CMS only.
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-products');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-products');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->can('manage-products');
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->can('manage-products');
    }
}
