<?php

namespace App\Policies;

use App\Models\ProductCategory;
use App\Models\User;

class ProductCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-products');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-products');
    }

    public function update(User $user, ProductCategory $productCategory): bool
    {
        return $user->can('manage-products');
    }

    public function delete(User $user, ProductCategory $productCategory): bool
    {
        return $user->can('manage-products');
    }
}
