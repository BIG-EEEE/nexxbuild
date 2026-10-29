<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Support\Cache\ContentCache;
use Illuminate\Http\Response;

/**
 * The site's first sitemap (M13 §20) — no prior system existed to reuse or
 * duplicate. Deliberately one flat XML response built from real published
 * content only; draft/scheduled posts and unpublished projects/products
 * never appear, the same visibility rule their own public routes enforce.
 */
class SitemapController extends Controller
{
    private const SEO = 'seo:id,seo_metable_id,seo_metable_type,robots';

    public function __invoke(): Response
    {
        // Cached until any public content changes (FlushesContentCache).
        $xml = ContentCache::remember('sitemap:'.url('/'), fn () => $this->build());

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    private function build(): string
    {
        $urls = collect();
        // An item with an explicit noindex SEO override stays out of the sitemap, so the two never disagree.
        $noindex = fn ($model) => str_contains((string) $model->seo?->robots, 'noindex');

        foreach (['/', '/about', '/services', '/work', '/pricing', '/shop', '/contact', '/start-a-project', '/blog'] as $path) {
            $urls->push(['loc' => url($path), 'changefreq' => 'weekly', 'priority' => $path === '/' ? '1.0' : '0.8']);
        }

        Service::published()->with(self::SEO)->get(['id', 'slug', 'updated_at'])->reject($noindex)->each(
            fn (Service $s) => $urls->push(['loc' => url("/services/{$s->slug}"), 'lastmod' => $s->updated_at, 'priority' => '0.7'])
        );

        Project::public()->with(self::SEO)->get(['id', 'slug', 'updated_at'])->reject($noindex)->each(
            fn (Project $p) => $urls->push(['loc' => url("/work/{$p->slug}"), 'lastmod' => $p->updated_at, 'priority' => '0.6'])
        );

        Product::query()->active()->with(self::SEO)->get(['id', 'slug', 'updated_at'])->reject($noindex)->each(
            fn (Product $p) => $urls->push(['loc' => url("/shop/{$p->slug}"), 'lastmod' => $p->updated_at, 'priority' => '0.6'])
        );

        PostCategory::whereHas('posts', fn ($q) => $q->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now()))->get(['slug', 'updated_at'])->each(
                fn (PostCategory $c) => $urls->push(['loc' => url("/blog/category/{$c->slug}"), 'lastmod' => $c->updated_at, 'priority' => '0.5'])
            );

        Post::published()->with(self::SEO)->get(['id', 'slug', 'updated_at'])->reject($noindex)->each(
            fn (Post $p) => $urls->push(['loc' => url("/blog/{$p->slug}"), 'lastmod' => $p->updated_at, 'priority' => '0.7'])
        );

        // M17 — a page can opt itself out via an explicit noindex SEO
        // override (e.g. a thank-you/confirmation landing page); every
        // other published page appears.
        Page::published()->with(self::SEO)->get(['id', 'slug', 'updated_at'])
            ->reject($noindex)
            ->each(fn (Page $p) => $urls->push(['loc' => url("/{$p->slug}"), 'lastmod' => $p->updated_at, 'priority' => '0.6']));

        return view('sitemap', ['urls' => $urls])->render();
    }
}
