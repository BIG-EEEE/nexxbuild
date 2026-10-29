<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasSeo;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The M17 Page CMS entity — same status/scheduling posture as Post
 * (`status` is only ever 'draft' or 'published'; "scheduled" is computed
 * from `published_at` being in the future, not a third persisted state).
 * `content` is the same JSON block-array shape as `posts.content`,
 * validated by the same BlockSanitizer — one block system, not a second
 * CMS architecture.
 */
#[Fillable([
    'title', 'slug', 'excerpt', 'content', 'template', 'author_id',
    'featured_image', 'featured_image_alt', 'status', 'published_at',
])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use FlushesContentCache, HasFactory, HasSeo;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Server-side public gate — a page is only ever visitor-facing once
     * it's marked published AND its publish date has actually arrived, the
     * same posture Post::scopePublished()/Project::scopePublic() enforce.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', Carbon::now());
    }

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
