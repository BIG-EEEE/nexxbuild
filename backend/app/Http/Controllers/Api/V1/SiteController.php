<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Support\Api\PublicMedia;
use App\Support\Media\MediaMeta;
use Illuminate\Http\JsonResponse;

/**
 * Brand-wide public facts. An allow-list taken from the single settings row: licence, status page,
 * coming-soon, analytics, theme and installer fields are never included. Postal address, hours and
 * social profiles appear only when an administrator has actually entered them.
 */
class SiteController extends ApiController
{
    public function __invoke(): JsonResponse
    {
        $s = SiteSetting::current();

        $phones = array_values(array_filter([$s->contact_phone, $s->secondary_phone]));
        $og = MediaMeta::lookup($s->seo_default_og_image);

        $data = [
            'name' => $s->brand_name,
            'shortName' => $s->short_name,
            'tagline' => $s->tagline,
            'description' => $s->company_description,
            'contact' => array_filter([
                'email' => $s->contact_email,
                'salesEmail' => $s->sales_email,
                'phones' => array_map(static fn (string $p) => [
                    'display' => $p,
                    'tel' => preg_replace('/[^0-9+]/', '', $p),
                ], $phones),
                'location' => $s->contact_location,
                'availability' => $s->contact_availability_text,
            ], static fn ($v) => $v !== null && $v !== '' && $v !== []),
            'logo' => array_filter([
                'light' => $s->logo_path ? PublicMedia::url($s->logo_path) : null,
                'dark' => $s->dark_logo_path ? PublicMedia::url($s->dark_logo_path) : null,
                'mark' => $s->mark_path ? PublicMedia::url($s->mark_path) : null,
                'darkMark' => $s->dark_mark_path ? PublicMedia::url($s->dark_mark_path) : null,
            ]),
            'favicon' => $s->favicon_path ? PublicMedia::url($s->favicon_path) : null,
            'social' => SocialLink::query()->active()->ordered()->get()
                ->map(static fn (SocialLink $l) => ['label' => $l->label, 'url' => $l->url])
                ->values()
                ->all(),
            'footer' => array_filter(['text' => $s->footer_text, 'copyright' => $s->footer_copyright]),
            'seoDefaults' => array_filter([
                'title' => $s->seo_default_title,
                'description' => $s->seo_default_description,
                'ogImage' => $s->seo_default_og_image ? PublicMedia::url($s->seo_default_og_image) : null,
                'ogImageWidth' => $og['width'] ?? null,
                'ogImageHeight' => $og['height'] ?? null,
                'ogImageAlt' => $og['alt'] ?? null,
                'robots' => $s->seo_robots_default,
            ]),
        ];

        return $this->item(array_filter($data, static fn ($v) => $v !== null && $v !== [] && $v !== ''));
    }
}
