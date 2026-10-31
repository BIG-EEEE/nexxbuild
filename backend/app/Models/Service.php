<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\NotifiesFrontend;
use App\Models\Concerns\RedirectsOnSlugChange;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property-read SeoMeta|null $seo
 */
#[Fillable([
    'slug', 'name', 'tagline', 'short_description', 'description', 'problem',
    'outcomes', 'icon', 'featured_image', 'status', 'is_featured', 'order',
    'tier', 'hero_heading', 'hero_intro', 'problems', 'deliverables', 'process_steps',
    'related_services', 'cta_label', 'cta_href', 'content_updated_at',
])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use FlushesContentCache, HasFactory, HasSeo, NotifiesFrontend, RedirectsOnSlugChange;

    /** @return list<string> Frontend cache tags this model feeds (see FrontendRevalidator). */
    public function frontendTags(): array
    {
        return ['services', 'sitemap'];
    }

    public function publicPathPrefix(): string
    {
        return '/services';
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'outcomes' => 'array',
            'hero_intro' => 'array',
            'problems' => 'array',
            'deliverables' => 'array',
            'process_steps' => 'array',
            'related_services' => 'array',
            'content_updated_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class)->withPivot('label', 'position')->orderBy('name');
    }

    public function faqs(): MorphMany
    {
        return $this->morphMany(Faq::class, 'faqable');
    }

    public function testimonials(): MorphMany
    {
        return $this->morphMany(Testimonial::class, 'testimonial_subject');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->orderBy('name');
    }

    public function pricingPlans(): BelongsToMany
    {
        return $this->belongsToMany(PricingPlan::class, 'pricing_plan_service');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('name');
    }
}
