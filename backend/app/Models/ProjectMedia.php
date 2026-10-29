<?php

namespace App\Models;

use App\Models\Concerns\NotifiesFrontend;
use App\Support\Media\MediaMeta;
use Database\Factories\ProjectMediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'path', 'type', 'alt_text', 'caption', 'order', 'width', 'height'])]
class ProjectMedia extends Model
{
    /** @use HasFactory<ProjectMediaFactory> */
    use HasFactory, NotifiesFrontend;

    /** @return list<string> */
    public function frontendTags(): array
    {
        return ['projects'];
    }

    protected static function booted(): void
    {
        // Size and alt text come from the media library when the picture was picked from it.
        static::saving(static function (ProjectMedia $m): void {
            if ($m->width && $m->height && filled($m->alt_text)) {
                return;
            }
            if ($meta = MediaMeta::lookup($m->path)) {
                $m->width = $m->width ?: $meta['width'];
                $m->height = $m->height ?: $meta['height'];
                $m->alt_text = filled($m->alt_text) ? $m->alt_text : $meta['alt'];
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
