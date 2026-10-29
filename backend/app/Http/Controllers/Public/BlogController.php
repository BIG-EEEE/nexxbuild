<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\User;
use App\Services\Content\RelatedPostsService;
use App\Support\Blog\BlockHydrator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class BlogController extends Controller
{
    public function index(Request $request): Response
    {
        $categorySlug = $request->query('category');
        $category = $categorySlug ? PostCategory::where('slug', $categorySlug)->first() : null;

        $featured = Post::published()->featured()
            ->with(['category:id,name,slug', 'author:id,name,slug'])
            ->latest('published_at')
            ->first()
            ?? Post::published()
                ->with(['category:id,name,slug', 'author:id,name,slug'])
                ->latest('published_at')
                ->first();

        $posts = Post::published()
            ->when($featured, fn ($q) => $q->where('id', '!=', $featured->id))
            ->when($category, fn ($q) => $q->where('post_category_id', $category->id))
            ->with(['category:id,name,slug', 'author:id,name,slug'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        // Only categories that actually have published content — an empty
        // filter pill would be a dead end, not a useful navigation option.
        $categories = PostCategory::query()
            ->whereHas('posts', fn ($q) => $q->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now()))
            ->withCount(['posts as posts_count' => fn ($q) => $q->published()])
            ->orderBy('name')
            ->get();

        return Inertia::render('Public/Blog/Index', [
            'seo' => [
                'title' => $category ? "{$category->name} — Blog" : 'Blog',
                'description' => 'Practical, honest writing on web design, development, and digital strategy from Kwesi Moore Digital.',
                'path' => $category ? "/blog?category={$category->slug}" : '/blog',
            ],
            'featured' => $featured,
            'posts' => $posts,
            'categories' => $categories,
            'activeCategory' => $category,
        ]);
    }

    public function show(string $slug, RelatedPostsService $relatedPosts, BlockHydrator $hydrator): Response
    {
        $post = Post::query()
            ->where('slug', $slug)
            ->with(['category:id,name,slug', 'author:id,name,slug,bio', 'tags:id,name,slug', 'seo'])
            ->firstOrFail();

        // Server-side gate (M13 §1/§30) — the same posture as
        // Project::scopePublic(): a draft or future-dated post is never
        // reachable, even by a direct link to its exact slug.
        abort_unless($post->isLive(), HttpResponse::HTTP_NOT_FOUND);

        [$previous, $next] = $this->neighbours($post);
        $post->content = $hydrator->hydrate($post->content);

        return Inertia::render('Public/Blog/Show', [
            'seo' => $post->seoPayload("/blog/{$post->slug}"),
            'post' => $post,
            'related' => $relatedPosts->forPost($post)->values(),
            'previous' => $previous,
            'next' => $next,
        ]);
    }

    public function category(string $slug): Response
    {
        $category = PostCategory::where('slug', $slug)->with('seo')->firstOrFail();

        $posts = Post::published()
            ->where('post_category_id', $category->id)
            ->with(['category:id,name,slug', 'author:id,name,slug'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('Public/Blog/Category', [
            'seo' => $category->seoPayload("/blog/category/{$category->slug}"),
            'category' => $category,
            'posts' => $posts,
        ]);
    }

    public function tag(string $slug): Response
    {
        $tag = PostTag::where('slug', $slug)->firstOrFail();

        $posts = Post::published()
            ->whereHas('tags', fn ($q) => $q->where('post_tags.id', $tag->id))
            ->with(['category:id,name,slug', 'author:id,name,slug'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('Public/Blog/Tag', [
            'seo' => [
                'title' => "#{$tag->name} — Blog",
                'description' => "Articles tagged {$tag->name}.",
                'path' => "/blog/tag/{$tag->slug}",
            ],
            'tag' => $tag,
            'posts' => $posts,
        ]);
    }

    public function author(string $slug): Response
    {
        $author = User::where('slug', $slug)->whereNull('client_id')->firstOrFail();

        $posts = Post::published()
            ->where('author_id', $author->id)
            ->with(['category:id,name,slug'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        // Never expose more than name/bio publicly — no email, no role,
        // no internal identifiers (M13 §4).
        return Inertia::render('Public/Blog/Author', [
            'seo' => [
                'title' => "{$author->name} — Blog",
                'description' => $author->bio ?: "Articles written by {$author->name}.",
                'path' => "/blog/author/{$author->slug}",
            ],
            'author' => ['name' => $author->name, 'slug' => $author->slug, 'bio' => $author->bio],
            'posts' => $posts,
        ]);
    }

    /**
     * @return array{0: ?Post, 1: ?Post}
     */
    /**
     * Two indexed lookups instead of loading every published post to find
     * one row's position (M16 performance audit) — the previous
     * implementation scaled linearly with total post count on every
     * single article view.
     */
    private function neighbours(Post $post): array
    {
        $columns = ['id', 'slug', 'title', 'published_at'];

        // "Previous" = the next-older post; "next" = the next-newer one —
        // matches the reading direction a visitor actually experiences.
        $previous = Post::published()
            ->where('published_at', '<', $post->published_at)
            ->orderByDesc('published_at')
            ->first($columns);

        $next = Post::published()
            ->where('published_at', '>', $post->published_at)
            ->orderBy('published_at')
            ->first($columns);

        return [$previous, $next];
    }
}
