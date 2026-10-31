<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Support\Cache\ContentCache;
use Illuminate\Http\Response;

/**
 * A single RSS 2.0 feed at /blog/feed (M13 §19) — published posts only,
 * newest first. No per-category/per-tag feed variants; one clean feed is
 * enough for this milestone.
 */
class BlogFeedController extends Controller
{
    public function __invoke(): Response
    {
        // Cached until any public content changes (FlushesContentCache).
        $xml = ContentCache::remember('blog-feed:'.url('/'), function () {
            $posts = Post::published()
                ->with(['author:id,name'])
                ->latest('published_at')
                ->limit(20)
                ->get();

            $site = SiteSetting::current();

            return view('blog-feed', [
                'posts' => $posts,
                'siteName' => $site->brand_name,
                'siteDescription' => $site->seo_default_description,
            ])->render();
        });

        return response($xml, 200)->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
