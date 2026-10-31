<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Blog\BlockHydrator;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The M17 catch-all page resolver. Registered LAST across the entire app
 * (see routes/web.php) so every literal route — /about, /blog, /portal,
 * /login, and everything else — matches first; this controller is only
 * ever reached for a slug nothing else claimed. A draft or future-dated
 * page is never reachable here either, same posture as BlogController.
 */
class DynamicPageController extends Controller
{
    public function show(string $slug, BlockHydrator $hydrator): Response
    {
        $page = Page::query()
            ->where('slug', $slug)
            ->with('author:id,name', 'seo')
            ->firstOrFail();

        abort_unless($page->isLive(), HttpResponse::HTTP_NOT_FOUND);

        $page->content = $hydrator->hydrate($page->content);

        return Inertia::render('Public/Page', [
            'seo' => $page->seoPayload("/{$page->slug}"),
            'page' => $page,
        ]);
    }
}
