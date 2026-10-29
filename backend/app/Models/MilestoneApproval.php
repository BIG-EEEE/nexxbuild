<?php

namespace App\Models;

use App\Enums\MilestoneApprovalAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_milestone_id', 'user_id', 'action', 'comment'])]
class MilestoneApproval extends Model
{
    protected function casts(): array
    {
        return [
            'action' => MilestoneApprovalAction::class,
        ];
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ProjectMilestone::class, 'project_milestone_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
