<?php

namespace App\Models;

use Database\Factories\PricingPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'pricing_category_id', 'project_id', 'slug', 'name', 'eyebrow',
    'short_description', 'long_description', 'price_display_mode', 'billing_label',
    'cta_label', 'cta_url', 'is_featured', 'is_active', 'order',
    'note', 'delivery_timeframe', 'revisions_info', 'suitability_text', 'image_path',
])]
class PricingPlan extends Model
{
    /** @use HasFactory<PricingPlanFactory> */
    use HasFactory;

    public const DISPLAY_MODES = ['fixed', 'starting_from', 'custom_quote'];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PricingCategory::class, 'pricing_category_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(PricingPlanPrice::class);
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(PricingFeature::class, 'pricing_plan_feature')
            ->withPivot(['is_included', 'value_override', 'order'])
            ->withTimestamps()
            ->orderByPivot('order');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'pricing_plan_service')->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('name');
    }
}
