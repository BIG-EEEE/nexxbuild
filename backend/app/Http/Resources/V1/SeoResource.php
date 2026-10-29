<?php

namespace App\Http\Resources\V1;

use App\Models\SeoMeta;
use App\Support\Api\PublicMedia;

/** Allow-listed SEO block shared by services and projects. */
final class SeoResource
{
    /**
     * @return array<string, mixed>
     */
    public static function make(?SeoMeta $seo, string $fallbackTitle, ?string $fallbackDescription): array
    {
        $image = $seo ? PublicMedia::make(
            $seo->og_image,
            $seo->og_image_width,
            $seo->og_image_height,
            $seo->og_image_alt,
        ) : null;

        return array_filter([
            'title' => $seo?->title ?: $fallbackTitle,
            'description' => $seo?->description ?: (string) $fallbackDescription,
            'image' => $image,
            'canonicalUrl' => $seo?->canonical_url ?: null,
            'robots' => $seo?->robots ?: null,
            'ogTitle' => $seo?->og_title ?: null,
            'ogDescription' => $seo?->og_description ?: null,
        ], static fn ($v) => $v !== null);
    }
}
