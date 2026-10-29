<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\PostTag;
use App\Models\User;

class PostTagSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Blog Tags';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function search(User $user, string $term): array
    {
        return PostTag::query()
            ->where('name', 'like', "%{$term}%")
            ->limit(self::LIMIT)
            ->get(['id', 'name'])
            ->map(fn (PostTag $t) => [
                'title' => $t->name,
                'subtitle' => null,
                'url' => '/portal/admin/blog/tags',
            ])
            ->all();
    }
}
