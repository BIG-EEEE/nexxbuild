<?php

namespace App\Models;

use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'status', 'description', 'is_public', 'started_at', 'resolved_at', 'created_by'])]
class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    // Eloquent's inferred default ('incidents') doesn't match the
    // `status_`-prefixed table this migration actually created.
    protected $table = 'status_incidents';

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<StatusService, $this>
     */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(StatusService::class, 'status_incident_service', 'status_incident_id', 'status_service_id');
    }

    /**
     * @return HasMany<IncidentUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(IncidentUpdate::class, 'status_incident_id')->latest();
    }

    /**
     * @param  Builder<Incident>  $query
     * @return Builder<Incident>
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    /**
     * @param  Builder<Incident>  $query
     * @return Builder<Incident>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', 'resolved');
    }
}
