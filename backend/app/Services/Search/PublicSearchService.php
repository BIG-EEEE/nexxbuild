<?php

namespace App\Services\Search;

use App\Models\Page;
use App\Models\Post;
use App\Models\PricingPlan;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;

/**
 * Public-only search — services, work/case studies, products, pricing
 * plans, and blog posts, each filtered through the exact same visibility
 * scope its own public controller already uses (Service::published(),
 * Project::public(), Product::active(), PricingPlan::active(),
 * Post::published()). Never touches portal/admin data; that's
 * PortalSearchService's job, kept deliberately separate.
 *
 * `type` is a stable string key (service/project/product/pricing/post)
 * rather than a display label, so a future content type can register here
 * without reshaping the response the modal already consumes.
 */
class PublicSearchService
{
    private const LIMIT = 6;

    private const MIN_LENGTH = 2;

    private const MAX_LENGTH = 100;

    /**
     * @return array<int, array{type: string, items: array<int, array{title: string, subtitle: ?string, url: string, image: ?string}>}>
     */
    public function search(string $term): array
    {
        $term = mb_substr(trim($term), 0, self::MAX_LENGTH);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return [];
        }

        $groups = [];

        $services = Service::published()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('tagline', 'like', "%{$term}%")
                ->orWhere('short_description', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'slug', 'name', 'tagline']);
        $groups = $this->pushGroup($groups, 'service', $services, fn (Service $s) => [
            'title' => $s->name,
            'subtitle' => $s->tagline,
            'url' => "/services/{$s->slug}",
            'image' => null,
        ]);

        $projects = Project::public()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('summary', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'slug', 'name', 'summary', 'featured_image']);
        $groups = $this->pushGroup($groups, 'project', $projects, fn (Project $p) => [
            'title' => $p->name,
            'subtitle' => $p->summary,
            'url' => "/work/{$p->slug}",
            'image' => $p->featured_image,
        ]);

        $products = Product::query()->active()
            ->where('purchase_enabled', true)
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('short_description', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'slug', 'name', 'short_description', 'featured_image']);
        $groups = $this->pushGroup($groups, 'product', $products, fn (Product $p) => [
            'title' => $p->name,
            'subtitle' => $p->short_description,
            'url' => "/shop/{$p->slug}",
            'image' => $p->featured_image,
        ]);

        $plans = PricingPlan::query()->active()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('short_description', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'slug', 'name', 'short_description']);
        $groups = $this->pushGroup($groups, 'pricing', $plans, fn (PricingPlan $p) => [
            'title' => $p->name,
            'subtitle' => $p->short_description,
            // No per-plan public page exists — every plan is reachable only
            // via the /pricing listing, so that's the honest link target.
            'url' => '/pricing',
            'image' => null,
        ]);

        $posts = Post::published()
            ->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
                ->orWhere('excerpt', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'slug', 'title', 'excerpt', 'featured_image']);
        $groups = $this->pushGroup($groups, 'post', $posts, fn (Post $p) => [
            'title' => $p->title,
            'subtitle' => $p->excerpt,
            'url' => "/blog/{$p->slug}",
            'image' => $p->featured_image,
        ]);

        // M17 — pages (About, Privacy Policy, custom landing pages, ...),
        // same published-only scope every other type here uses.
        $pages = Page::published()
            ->where(fn ($q) => $q->where('title', 'like', "%{$term}%")
                ->orWhere('excerpt', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'slug', 'title', 'excerpt', 'featured_image']);
        $groups = $this->pushGroup($groups, 'page', $pages, fn (Page $p) => [
            'title' => $p->title,
            'subtitle' => $p->excerpt,
            'url' => "/{$p->slug}",
            'image' => $p->featured_image,
        ]);

        return $groups;
    }

    /**
     * @param  array<int, array{type: string, items: array<int, array{title: string, subtitle: ?string, url: string, image: ?string}>}>  $groups
     * @param  iterable<int, object>  $items
     * @return array<int, array{type: string, items: array<int, array{title: string, subtitle: ?string, url: string, image: ?string}>}>
     */
    private function pushGroup(array $groups, string $type, iterable $items, callable $map): array
    {
        $mapped = collect($items)->map($map)->all();

        if ($mapped === []) {
            return $groups;
        }

        $groups[] = ['type' => $type, 'items' => $mapped];

        return $groups;
    }
}
