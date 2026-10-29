<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A log of every attempted update transaction (M18 §D) -- many rows, not
 * a singleton (unlike LicenseState/InstallationState/UpdateCheckState),
 * since this is genuinely a history rather than "current state." Never
 * stores secrets: failure_reason is scrubbed of anything resembling the
 * license key before being saved (see UpdateTransactionService).
 *
 * @property int $id
 * @property string $previous_version
 * @property string $new_version
 * @property Carbon $started_at
 * @property Carbon|null $completed_at
 * @property string $status
 * @property string|null $failure_reason
 * @property int|null $initiated_by
 * @property string|null $release_identifier
 */
#[Fillable([
    'previous_version', 'new_version', 'started_at', 'completed_at',
    'status', 'failure_reason', 'initiated_by', 'release_identifier',
])]
class UpdateHistory extends Model
{
    // Eloquent's naming convention would guess "update_histories" --
    // the real migration deliberately names the table "update_history"
    // (matching how this app talks about it everywhere else, "update
    // history" not "update histories").
    protected $table = 'update_history';

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }
}
