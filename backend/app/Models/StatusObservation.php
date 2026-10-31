<?php

namespace App\Models;

use Database\Factories\StatusObservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One real heartbeat record (M14 status:heartbeat). This is the only
 * source uptime percentages and history bars are ever computed from —
 * never generated or estimated.
 */
#[Fillable(['status_service_id', 'status', 'note', 'checked_at'])]
class StatusObservation extends Model
{
    /** @use HasFactory<StatusObservationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'checked_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(StatusService::class, 'status_service_id');
    }
}
