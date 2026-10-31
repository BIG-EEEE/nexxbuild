<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Page;
use App\Models\User;

class PageSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Pages';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function search(User $user, string $term): array
    {
        return Page::query()
            ->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
                ->orWhere('excerpt', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'title', 'status'])
            ->map(fn (Page $p) => [
                'title' => $p->title,
                'subtitle' => ucfirst($p->status),
                'url' => "/portal/admin/pages/{$p->id}/edit",
            ])
            ->all();
    }
}
