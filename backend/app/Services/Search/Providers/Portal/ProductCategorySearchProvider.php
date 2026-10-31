<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\ProductCategory;
use App\Models\User;

class ProductCategorySearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Product Categories';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-products');
    }

    public function search(User $user, string $term): array
    {
        return ProductCategory::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'name'])
            ->map(fn (ProductCategory $c) => [
                'title' => $c->name,
                'subtitle' => null,
                'url' => '/portal/admin/commerce/products',
            ])
            ->all();
    }
}
