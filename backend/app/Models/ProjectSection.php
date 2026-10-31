<?php

namespace App\Models;

use Database\Factories\ProjectSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The closed block system for case-study visual storytelling (M4 §6) — see
 * the migration comment for why `type` is a validated string, not a DB enum.
 */
#[Fillable(['project_id', 'type', 'content', 'order'])]
class ProjectSection extends Model
{
    /** @use HasFactory<ProjectSectionFactory> */
    use HasFactory;

    public const TYPES = [
        'gallery',
        'image_text',
        'full_bleed_image',
        'metrics',
        'testimonial',
        'timeline',
        'cta',
        'custom',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
