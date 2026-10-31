<?php

namespace App\Models;

use App\Enums\RequestCategory;
use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use Database\Factories\ProjectRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id', 'requested_by', 'assigned_to', 'title', 'description',
    'category', 'status', 'priority',
])]
class ProjectRequest extends Model
{
    /** @use HasFactory<ProjectRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'category' => RequestCategory::class,
            'status' => RequestStatus::class,
            'priority' => RequestPriority::class,
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ProjectMessage::class)->oldest();
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', [RequestStatus::Resolved->value, RequestStatus::Closed->value]);
    }
}
