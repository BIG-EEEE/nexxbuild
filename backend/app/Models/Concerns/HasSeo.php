<?php

namespace App\Models\Concerns;

use App\Models\SeoMeta;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * One trait + one polymorphic table (`seo_meta`) serves every SEO-able model
 * (Service now; Project/Product/Page/Post as those milestones land) instead
 * of duplicating SEO columns per table (M0 §E/§N).
 */
trait HasSeo
{
    /**
     * @return MorphOne<SeoMeta, $this>
     */
    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seo_metable');
    }

    /**
     * Resolved SEO values with fallbacks (M0 §N): title falls back to the
     * entity's name + site suffix, og_image falls back to the entity's own
     * featured image, so nothing renders blank purely by omission.
     */
    public function seoPayload(string $path): array
    {
        $seo = $this->seo;
        // Post uses `title` rather than `name` — checked second so it never
        // shadows the `name` column every other SEO-able model already has.
        $name = $this->name ?? $this->title ?? null;

        // Title is left un-suffixed here — the `Seo` component already
        // appends " · {site name}" for every page, so suffixing twice would
        // double up for both the default (entity name) and an admin override.
        $title = $seo?->title ?: $name;
        // Different SEO-able models use different column names for their
        // natural-language summary (Service: short_description, Project:
        // summary, Post: excerpt) — check each rather than forcing every
        // model onto one column name.
        $description = $seo?->description ?: ($this->short_description ?? $this->summary ?? $this->excerpt ?? null);
        $ogImage = $seo?->og_image ?: ($this->featured_image ?? null);

        return [
            'title' => $title,
            'description' => $description,
            'path' => $path,
            'canonical' => $seo?->canonical_url ?: null,
            // featured_image/og_image are stored as root-relative public paths
            // (e.g. "/images/services/x.jpg"), matching the existing
            // public/images convention — not a storage-disk file.
            'image' => $ogImage,
            // Falls back to the Super-Admin-configured site-wide default
            // rather than a hardcoded literal — a robots policy change in
            // Settings now actually reaches every entity that hasn't set
            // its own override, not just pages with no SeoMeta fallback
            // logic of their own.
            'robots' => $seo?->robots ?: (SiteSetting::current()->seo_robots_default ?: 'index,follow'),
        ];
    }
}
