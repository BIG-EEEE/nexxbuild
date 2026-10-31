<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasSeo;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * `status` is only ever 'draft' or 'published' (M13 §1) — "scheduled" is a
 * computed state (published + `published_at` still in the future), the
 * same posture `Project::scopePublic()` already established for case
 * studies, kept here for the same reason: one less piece of state that can
 * drift out of sync with its own date.
 */
#[Fillable([
    'title', 'slug', 'excerpt', 'content', 'post_category_id', 'author_id',
    'featured_image', 'featured_image_alt', 'status', 'published_at', 'is_featured', 'reading_time',
])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use FlushesContentCache, HasFactory, HasSeo;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            // M13.1 — a JSON block array (see App\Support\Blog\BlockTypes),
            // not Markdown text. Same column as before; only what it holds
            // changed, so no migration was needed.
            'content' => 'array',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'reading_time' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PostCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsToMany<PostTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(PostTag::class, 'post_post_tag')->orderBy('name');
    }

    /**
     * Server-side public gate (M13 §1/§30) — a post is only ever
     * visitor-facing once it's marked published AND its publish date has
     * actually arrived. A future-dated published post (i.e. "scheduled")
     * never leaks through this scope.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', Carbon::now());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * True once published *and* the publish date has arrived — the exact
     * condition `scopePublished` filters on, exposed per-instance for admin
     * UI badges (Draft / Scheduled / Published) without a duplicate status.
     */
    public function isLive(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->isPast();
    }

    public function isScheduled(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }
}
