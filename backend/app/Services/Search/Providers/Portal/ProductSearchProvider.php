<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Product;
use App\Models\User;

class ProductSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Products';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-products');
    }

    public function search(User $user, string $term): array
    {
        return Product::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('short_description', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'short_description'])
            ->map(fn (Product $p) => [
                'title' => $p->name,
                'subtitle' => $p->short_description,
                'url' => "/portal/admin/commerce/products/{$p->id}/edit",
            ])
            ->all();
    }
}
