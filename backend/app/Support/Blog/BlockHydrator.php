<?php

namespace App\Support\Blog;

use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Support\Forms\FormHydrator;

/**
 * The read-side counterpart to BlockSanitizer — turns a related-content
 * block's stored IDs into real, currently-visible entity data before the
 * page ever reaches the client, so the renderer never has to trust (or
 * re-fetch) anything itself. An ID that's since been unpublished/deleted
 * simply drops out of the rendered list rather than 404ing the page.
 */
class BlockHydrator
{
    /**
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public function hydrate(array $blocks): array
    {
        return array_map(function (array $block) {
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            $block['data'] = match ($block['type'] ?? null) {
                'related_services' => ['services' => $this->services($data['service_ids'] ?? [])],
                'related_projects' => ['projects' => $this->projects($data['project_ids'] ?? [])],
                'related_products' => ['products' => $this->products($data['product_ids'] ?? [])],
                'testimonials' => ['testimonials' => $this->testimonials($data['testimonial_ids'] ?? [])],
                'form' => ['form' => $this->form($data['form_id'] ?? null)],
                default => $data,
            };

            return $block;
        }, $blocks);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function services(mixed $ids): array
    {
        if (! is_array($ids) || $ids === []) {
            return [];
        }

        return Service::published()->whereIn('id', $ids)->get(['id', 'slug', 'name', 'tagline'])
            ->map(fn (Service $s) => ['slug' => $s->slug, 'name' => $s->name, 'tagline' => $s->tagline])
            ->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function projects(mixed $ids): array
    {
        if (! is_array($ids) || $ids === []) {
            return [];
        }

        return Project::public()->whereIn('id', $ids)->get(['id', 'slug', 'name', 'summary', 'featured_image'])
            ->map(fn (Project $p) => ['slug' => $p->slug, 'name' => $p->name, 'summary' => $p->summary, 'featured_image' => $p->featured_image])
            ->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function products(mixed $ids): array
    {
        if (! is_array($ids) || $ids === []) {
            return [];
        }

        return Product::query()->active()->whereIn('id', $ids)->get(['id', 'slug', 'name', 'short_description', 'featured_image'])
            ->map(fn (Product $p) => ['slug' => $p->slug, 'name' => $p->name, 'short_description' => $p->short_description, 'featured_image' => $p->featured_image])
            ->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function testimonials(mixed $ids): array
    {
        if (! is_array($ids) || $ids === []) {
            return [];
        }

        return Testimonial::published()->whereIn('id', $ids)->get(['id', 'author', 'role', 'company', 'avatar', 'quote'])
            ->map(fn (Testimonial $t) => [
                'author' => $t->author, 'role' => $t->role, 'company' => $t->company,
                'avatar' => $t->avatar, 'quote' => $t->quote,
            ])
            ->values()->all();
    }

    /**
     * Never crashes the page — a deleted or deactivated form simply
     * renders nothing (M17 §33), the same graceful-degradation posture
     * every other referenced-entity block already follows.
     *
     * @return array<string, mixed>|null
     */
    private function form(mixed $id): ?array
    {
        if (! is_int($id)) {
            return null;
        }

        return FormHydrator::hydrate($id);
    }
}
