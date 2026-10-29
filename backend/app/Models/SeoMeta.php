<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\NotifiesFrontend;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['title', 'description', 'canonical_url', 'og_image', 'robots', 'og_title', 'og_description', 'og_image_alt', 'og_image_width', 'og_image_height'])]
class SeoMeta extends Model
{
    use FlushesContentCache, NotifiesFrontend;

    protected $table = 'seo_meta';

    /** @return list<string> SEO belongs to whichever record owns it. */
    public function frontendTags(): array
    {
        return match ($this->seo_metable_type) {
            Service::class => ['services', 'sitemap'],
            Project::class => ['projects', 'sitemap'],
            default => [],
        };
    }

    public function seoMetable(): MorphTo
    {
        return $this->morphTo('seo_metable');
    }
}
