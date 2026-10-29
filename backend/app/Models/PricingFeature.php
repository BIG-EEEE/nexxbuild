<?php

namespace App\Models;

use Database\Factories\PricingFeatureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name', 'description', 'icon', 'group', 'order'])]
class PricingFeature extends Model
{
    /** @use HasFactory<PricingFeatureFactory> */
    use HasFactory;

    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(PricingPlan::class, 'pricing_plan_feature')
            ->withPivot(['is_included', 'value_override', 'order'])
            ->withTimestamps();
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('name');
    }
}
