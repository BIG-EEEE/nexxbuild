<?php

namespace App\Models;

use Database\Factories\ProjectActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Controlled activity/event log (M8 §15) — `type` is one of the constants
 * below at write time, `description` is precomputed human-readable text
 * (never reconstructed from `type` client-side). Same closed-list
 * discipline as ProjectSection::TYPES (M4).
 */
#[Fillable(['project_id', 'causer_id', 'type', 'description', 'subject_type', 'subject_id', 'metadata'])]
class ProjectActivity extends Model
{
    /** @use HasFactory<ProjectActivityFactory> */
    use HasFactory;

    public const PROJECT_CREATED = 'project_created';

    public const STATUS_CHANGED = 'status_changed';

    public const MILESTONE_CREATED = 'milestone_created';

    public const MILESTONE_STATUS_CHANGED = 'milestone_status_changed';

    public const MILESTONE_APPROVED = 'milestone_approved';

    public const MILESTONE_CHANGES_REQUESTED = 'milestone_changes_requested';

    public const MILESTONE_COMPLETED = 'milestone_completed';

    public const REQUEST_SUBMITTED = 'request_submitted';

    public const REQUEST_STATUS_CHANGED = 'request_status_changed';

    public const FILE_UPLOADED = 'file_uploaded';

    public const MESSAGE_POSTED = 'message_posted';

    public const STAFF_ASSIGNED = 'staff_assigned';

    public const STAFF_REMOVED = 'staff_removed';

    public const TYPES = [
        self::PROJECT_CREATED,
        self::STATUS_CHANGED,
        self::MILESTONE_CREATED,
        self::MILESTONE_STATUS_CHANGED,
        self::MILESTONE_APPROVED,
        self::MILESTONE_CHANGES_REQUESTED,
        self::MILESTONE_COMPLETED,
        self::REQUEST_SUBMITTED,
        self::REQUEST_STATUS_CHANGED,
        self::FILE_UPLOADED,
        self::MESSAGE_POSTED,
        self::STAFF_ASSIGNED,
        self::STAFF_REMOVED,
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function causer(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Central write path so `type` always comes from the allow-list above —
     * nothing should insert an activity row by hand elsewhere.
     */
    public static function record(
        Project $project,
        string $type,
        string $description,
        ?User $causer = null,
        ?Model $subject = null,
        ?array $metadata = null,
    ): self {
        return self::create([
            'project_id' => $project->id,
            'causer_id' => $causer?->id,
            'type' => $type,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'metadata' => $metadata,
        ]);
    }
}
