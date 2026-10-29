<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Project;
use App\Models\Service;
use App\Support\Api\PublicContent;
use Illuminate\Http\JsonResponse;

/** Paths of published, indexable records. lastmod is the deliberate content date, never updated_at. */
class SitemapController extends ApiController
{
    public function __invoke(): JsonResponse
    {
        $entries = [];

        PublicContent::services()->with('seo')->ordered()->get()->each(function (Service $s) use (&$entries): void {
            if (! str_contains((string) $s->seo?->robots, 'noindex')) {
                $entries[] = array_filter([
                    'path' => '/services/'.$s->slug,
                    'lastmod' => $s->content_updated_at?->toIso8601String(),
                ]);
            }
        });

        PublicContent::projects()->with('seo')->ordered()->get()->each(function (Project $p) use (&$entries): void {
            if (! str_contains((string) $p->seo?->robots, 'noindex')) {
                $entries[] = array_filter([
                    'path' => '/work/'.$p->slug,
                    'lastmod' => $p->content_updated_at?->toIso8601String(),
                ]);
            }
        });

        return $this->item($entries);
    }
}
