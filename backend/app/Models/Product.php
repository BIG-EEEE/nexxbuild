<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasSeo;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A real, sellable KMD offering — distinct from PricingPlan (M7), which
 * exists to compare/inquire, not to check out (M11 §3/§26). A plan may
 * optionally point at the Product that represents its buyable form.
 */
#[Fillable([
    'slug', 'name', 'short_description', 'description', 'product_category_id', 'pricing_plan_id',
    'product_type', 'featured_image', 'gallery', 'price', 'sale_price', 'currency',
    'is_active', 'is_featured', 'purchase_enabled', 'availability_note', 'order',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use FlushesContentCache, HasFactory, HasSeo;

    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'gallery' => 'array',
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'purchase_enabled' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    /**
     * @return BelongsTo<PricingPlan, $this>
     */
    public function pricingPlan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * The price a customer actually pays right now — never trust a
     * frontend-submitted price for this (M11 §29/§30); every checkout
     * total is recalculated from this at request time.
     */
    public function currentPrice(): string
    {
        return $this->sale_price ?? $this->price;
    }

    public function isPurchasable(): bool
    {
        return $this->is_active && $this->purchase_enabled;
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
