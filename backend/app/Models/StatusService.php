<?php

namespace App\Models;

use Database\Factories\StatusServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A monitored component (M14). `internal_key` links it to a
 * HealthCheckService check for automated observations; a service with no
 * `internal_key` is updated only through incidents. `is_public` is the
 * Super-Admin switch for the /status page — every service here is
 * something the platform can actually evaluate, never a placeholder.
 */
#[Fillable(['name', 'slug', 'description', 'internal_key', 'is_public', 'sort_order', 'monitoring_started_on'])]
class StatusService extends Model
{
    /** @use HasFactory<StatusServiceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'monitoring_started_on' => 'date',
        ];
    }

    /**
     * @return HasMany<StatusObservation, $this>
     */
    public function observations(): HasMany
    {
        return $this->hasMany(StatusObservation::class);
    }

    /**
     * @return BelongsToMany<Incident, $this>
     */
    public function incidents(): BelongsToMany
    {
        return $this->belongsToMany(Incident::class, 'status_incident_service', 'status_service_id', 'status_incident_id');
    }

    /**
     * @param  Builder<StatusService>  $query
     * @return Builder<StatusService>
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    /**
     * @param  Builder<StatusService>  $query
     * @return Builder<StatusService>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
