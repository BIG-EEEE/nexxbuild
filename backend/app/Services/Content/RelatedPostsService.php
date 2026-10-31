<?php

namespace App\Services\Content;

use App\Models\Post;
use Illuminate\Support\Collection;

/**
 * A deterministic relevance order (M13 §15) — no recommendation engine.
 * Same category first, then shared tags, then most recent — each tier
 * only fills the slots the previous tier left empty, and every candidate
 * is drawn from `Post::published()` so an unpublished post (or the
 * article itself) can never appear.
 */
class RelatedPostsService
{
    private const LIMIT = 3;

    /**
     * @return Collection<int, Post>
     */
    public function forPost(Post $post): Collection
    {
        $related = collect();
        $tagIds = $post->tags->pluck('id');

        if ($post->post_category_id) {
            $related = $related->merge(
                Post::published()
                    ->where('id', '!=', $post->id)
                    ->where('post_category_id', $post->post_category_id)
                    ->with(['category:id,name,slug', 'author:id,name,slug'])
                    ->latest('published_at')
                    ->limit(self::LIMIT)
                    ->get()
            );
        }

        if ($related->count() < self::LIMIT && $tagIds->isNotEmpty()) {
            $remaining = self::LIMIT - $related->count();

            $related = $related->merge(
                Post::published()
                    ->where('id', '!=', $post->id)
                    ->whereNotIn('id', $related->pluck('id'))
                    ->whereHas('tags', fn ($q) => $q->whereIn('post_tags.id', $tagIds))
                    ->with(['category:id,name,slug', 'author:id,name,slug'])
                    ->latest('published_at')
                    ->limit($remaining)
                    ->get()
            );
        }

        if ($related->count() < self::LIMIT) {
            $remaining = self::LIMIT - $related->count();

            $related = $related->merge(
                Post::published()
                    ->where('id', '!=', $post->id)
                    ->whereNotIn('id', $related->pluck('id'))
                    ->with(['category:id,name,slug', 'author:id,name,slug'])
                    ->latest('published_at')
                    ->limit($remaining)
                    ->get()
            );
        }

        return $related->take(self::LIMIT)->values();
    }
}
