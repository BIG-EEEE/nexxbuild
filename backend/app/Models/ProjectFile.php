<?php

namespace App\Models;

use App\Enums\FileCategory;
use Database\Factories\ProjectFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Fillable([
    'project_id', 'uploaded_by', 'disk', 'path', 'original_filename',
    'mime_type', 'size', 'category', 'client_visible',
])]
class ProjectFile extends Model
{
    /** @use HasFactory<ProjectFileFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'category' => FileCategory::class,
            'client_visible' => 'boolean',
            'size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeClientVisible(Builder $query): Builder
    {
        return $query->where('client_visible', true);
    }

    /**
     * Never a public URL — files live on the private `local` disk and are
     * only reachable through a policy-checked download route (M8 §16/§17).
     */
    public function download(): StreamedResponse
    {
        return Storage::disk($this->disk)->download($this->path, $this->original_filename);
    }
}
