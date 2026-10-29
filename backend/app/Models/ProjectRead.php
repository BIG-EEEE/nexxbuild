<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'user_id', 'last_read_at'])]
class ProjectRead extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'last_read_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function markRead(Project $project, User $user): void
    {
        self::updateOrCreate(
            ['project_id' => $project->id, 'user_id' => $user->id],
            ['last_read_at' => now()],
        );
    }
}
