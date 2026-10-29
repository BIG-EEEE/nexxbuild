<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'disk', 'path', 'thumbnail_path', 'filename', 'original_filename', 'mime_type', 'size',
    'width', 'height', 'alt_text', 'title', 'caption', 'description', 'uploaded_by',
    'optimized_size', 'variants', 'processing_status', 'processing_error',
])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'optimized_size' => 'integer',
            'variants' => 'array',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * The best available URL for a given responsive size — falls back to the
     * original `path` whenever that variant hasn't been generated (processing
     * pending/failed/skipped, or this row predates the optimization pipeline),
     * so every consumer can render immediately without checking processing state.
     */
    public function urlFor(string $variant = 'large'): string
    {
        return $this->variants[$variant]['webp'] ?? $this->variants[$variant]['fallback'] ?? $this->path;
    }

    public function savingsPercent(): ?float
    {
        if (! $this->optimized_size || ! $this->size) {
            return null;
        }

        return round((1 - ($this->optimized_size / $this->size)) * 100, 1);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('original_filename', 'like', "%{$term}%")
                ->orWhere('alt_text', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%");
        });
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        if (! $type || $type === 'all') {
            return $query;
        }

        return $query->where('mime_type', 'like', "{$type}/%");
    }
}
