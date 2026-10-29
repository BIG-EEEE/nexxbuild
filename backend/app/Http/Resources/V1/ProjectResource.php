<?php

namespace App\Http\Resources\V1;

use App\Models\Project;
use App\Models\ProjectMedia;
use App\Support\Api\PublicMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public shape of a portfolio project (`projectSchema` in the frontend).
 *
 * Deliberately never serialised: client_id, budget, internal_notes, start/end dates, role,
 * the engagement workflow (milestones, requests, messages, files, assignments), and the
 * permission fields. The model is mapped field by field.
 *
 * @mixin Project
 */
class ProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Project $p */
        $p = $this->resource;

        $serviceSlugs = $p->services->where('status', 'published')->sortBy('order')->pluck('slug')->values()->all();

        $screenshots = $p->media
            ->where('type', 'screenshot')
            ->map(static function (ProjectMedia $m): ?array {
                $media = PublicMedia::make($m->path, $m->width, $m->height, $m->alt_text);

                return $media ? array_filter(['media' => $media, 'caption' => $m->caption ?: null]) : null;
            })
            ->filter()
            ->values()
            ->all();

        $data = [
            'slug' => $p->slug,
            'name' => $p->name,
            'category' => $p->category_label ?: (string) $p->categories->first()?->name,
            'summary' => (string) $p->summary,
            'cover' => PublicMedia::make($p->featured_image, $p->cover_width, $p->cover_height, $p->cover_alt),
            'services' => $serviceSlugs,
            'order' => (int) $p->order,
            'status' => 'published',
            'context' => array_values((array) $p->context),
            'work' => array_values((array) $p->work),
            'solution' => array_values((array) $p->solution),
            'technologies' => TechnologyRef::many($p->technologies),
            'screenshots' => $screenshots,
            'outcomes' => array_values((array) $p->outcomes),
            'seo' => SeoResource::make($p->seo, $p->name, $p->summary),
        ];

        $url = trim((string) $p->external_url);
        if ($url !== '' && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL)) {
            $data['externalUrl'] = $url;
        }

        return $data;
    }
}
