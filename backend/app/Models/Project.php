<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\NotifiesFrontend;
use App\Models\Concerns\RedirectsOnSlugChange;
use App\Support\Media\MediaMeta;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property-read SeoMeta|null $seo
 *
 * One row is both an internal engagement and, once `is_public` +
 * `published_at` are set, a public case study (M0 §E/§I) — the CMS doesn't
 * duplicate content the PM side already owns.
 */
#[Fillable([
    'slug', 'name', 'client_id', 'status', 'start_date', 'end_date', 'budget', 'internal_notes',
    'is_public', 'summary', 'overview', 'challenge', 'strategy', 'results',
    'featured_image', 'external_url', 'role', 'is_featured', 'published_at', 'order',
    'category_label', 'context', 'work', 'solution', 'outcomes', 'cover_alt', 'cover_width',
    'cover_height', 'permission_recorded_at', 'permission_note', 'content_updated_at',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use FlushesContentCache, HasFactory, HasSeo, NotifiesFrontend, RedirectsOnSlugChange;

    /** @return list<string> Frontend cache tags this model feeds (see FrontendRevalidator). */
    public function frontendTags(): array
    {
        return ['projects', 'sitemap'];
    }

    public function publicPathPrefix(): string
    {
        return '/work';
    }

    protected static function booted(): void
    {
        // A cover picked from the media library brings its size and alt text with it, so the editor
        // does not retype them. Anything the editor typed is kept.
        static::saving(static function (Project $p): void {
            if (blank($p->featured_image) || ($p->cover_width && $p->cover_height && filled($p->cover_alt))) {
                return;
            }
            if ($meta = MediaMeta::lookup($p->featured_image)) {
                $p->cover_width = $p->cover_width ?: $meta['width'];
                $p->cover_height = $p->cover_height ?: $meta['height'];
                $p->cover_alt = filled($p->cover_alt) ? $p->cover_alt : $meta['alt'];
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'is_public' => 'boolean',
            'is_featured' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
            'published_at' => 'datetime',
            'permission_recorded_at' => 'datetime',
            'content_updated_at' => 'datetime',
            'context' => 'array',
            'work' => 'array',
            'solution' => 'array',
            'outcomes' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ProjectCategory::class, 'project_category_project')->orderBy('name');
    }

    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class)->withPivot('label', 'position')->orderBy('name');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->orderBy('name');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProjectMedia::class)->orderBy('order');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ProjectSection::class)->orderBy('order');
    }

    public function testimonials(): MorphMany
    {
        return $this->morphMany(Testimonial::class, 'testimonial_subject');
    }

    public function pricingPlans(): HasMany
    {
        return $this->hasMany(PricingPlan::class);
    }

    /**
     * @return HasMany<ProjectMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class)->orderBy('order');
    }

    /**
     * @return HasMany<ProjectRequest, $this>
     */
    public function requests(): HasMany
    {
        return $this->hasMany(ProjectRequest::class)->latest();
    }

    /**
     * @return HasMany<ProjectMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ProjectMessage::class)->oldest();
    }

    /**
     * @return HasMany<ProjectActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(ProjectActivity::class)->latest();
    }

    /**
     * @return HasMany<ProjectFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ProjectFile::class)->latest();
    }

    /**
     * @return HasMany<ProjectAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(ProjectAssignment::class);
    }

    /**
     * Whether a staff member is on this project's team — the gate behind
     * the Developer role's entire operational workspace (M9 §4): a
     * Developer sees and can act on a project only once actually assigned
     * to it, never every project in the system.
     */
    public function isAssignedTo(User $user): bool
    {
        return $this->relationLoaded('assignments')
            ? $this->assignments->contains('user_id', $user->id)
            : $this->assignments()->where('user_id', $user->id)->exists();
    }

    /**
     * Server-side public gate (M4 §29) — a project is only ever visitor-
     * facing when both flags agree. Never rely on the frontend to hide an
     * unpublished project; every public query must go through this scope.
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', Carbon::now());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderByDesc('published_at');
    }
}
