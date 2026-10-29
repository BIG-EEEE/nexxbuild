<?php

namespace App\Http\Resources\V1;

use App\Models\Service;
use App\Support\Api\PublicMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public shape of a service (frontend/src/lib/content/schema.ts `serviceSchema`).
 * An explicit allow-list: the model is never serialised wholesale.
 *
 * @mixin Service
 */
class ServiceResource extends JsonResource
{
    /** @var list<string>|null Slugs of every published service, resolved once per request. */
    private static ?array $publishedSlugs = null;

    public static function resetCache(): void
    {
        self::$publishedSlugs = null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Service $s */
        $s = $this->resource;

        $published = self::$publishedSlugs ??= Service::query()->published()->pluck('slug')->all();
        $related = array_values(array_filter(
            (array) $s->related_services,
            static fn ($slug) => $slug !== $s->slug && in_array($slug, $published, true),
        ));

        $data = [
            'slug' => $s->slug,
            'name' => $s->name,
            'tier' => $s->tier,
            'order' => (int) $s->order,
            'summary' => $s->short_description,
            'status' => 'published',
            'headline' => $s->hero_heading ?: $s->tagline,
            'intro' => array_values((array) ($s->hero_intro ?: [$s->description])),
            'problems' => array_values((array) $s->problems),
            'deliverables' => array_values((array) $s->deliverables),
            'technologies' => TechnologyRef::many($s->technologies),
            'faqs' => $s->faqs
                ->where('status', 'published')
                ->sortBy([['order', 'asc'], ['id', 'asc']])
                ->map(static fn ($f) => ['question' => $f->question, 'answer' => $f->answer])
                ->values()
                ->all(),
            'relatedServices' => $related,
            'seo' => SeoResource::make($s->seo, $s->name, $s->short_description),
        ];

        if ($icon = PublicMedia::localPath($s->icon)) {
            $data['icon'] = $icon;
        }
        if (! empty($s->process_steps)) {
            $data['process'] = array_values((array) $s->process_steps);
        }
        if ($s->cta_label && $s->cta_href) {
            $data['cta'] = ['label' => $s->cta_label, 'href' => $s->cta_href];
        }

        return $data;
    }
}
