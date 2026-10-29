<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Post;
use App\Models\User;

/**
 * Deliberately unfiltered by `status` — matches PostController::index(),
 * which shows drafts/scheduled/published posts alike to anyone with
 * manage-website. Search should never be narrower than the list page the
 * same user already sees.
 */
class PostSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Blog Posts';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function search(User $user, string $term): array
    {
        return Post::query()
            ->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
                ->orWhere('excerpt', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'title', 'status'])
            ->map(fn (Post $p) => [
                'title' => $p->title,
                'subtitle' => ucfirst($p->status),
                'url' => "/portal/admin/blog/posts/{$p->id}/edit",
            ])
            ->all();
    }
}
