<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['status_incident_id', 'status', 'message', 'author_id'])]
class IncidentUpdate extends Model
{
    // Eloquent's inferred default ('incident_updates') doesn't match the
    // `status_`-prefixed table this migration actually created.
    protected $table = 'status_incident_updates';

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'status_incident_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
