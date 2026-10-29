<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePostRequest;
use App\Http\Requests\Admin\UpdatePostRequest;
use App\Models\Form;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\Content\RelatedPostsService;
use App\Support\Blog\BlockHydrator;
use App\Support\Blog\BlockSanitizer;
use App\Support\Blog\BlockTextExtractor;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Post::class);

        return Inertia::render('Portal/Admin/Blog/Posts/Index', [
            'posts' => Post::query()
                ->with(['category:id,name', 'author:id,name'])
                ->latest('updated_at')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Post::class);

        return Inertia::render('Portal/Admin/Blog/Posts/Form', $this->formProps());
    }

    public function store(StorePostRequest $request, BlockSanitizer $sanitizer, BlockTextExtractor $text): RedirectResponse
    {
        $data = $this->preparedData($request, $sanitizer, $text);

        $post = Post::create($data);
        $post->tags()->sync($request->input('tag_ids', []));

        User::whereKey($post->author_id)->first()?->ensureAuthorSlug();

        if ($seo = $request->input('seo')) {
            $post->seo()->create(array_filter($seo));
        }

        return to_route('portal.admin.blog.posts.index')->with('success', 'Post created.');
    }

    public function edit(Post $post): Response
    {
        $this->authorize('update', $post);

        return Inertia::render('Portal/Admin/Blog/Posts/Form', [
            ...$this->formProps(),
            'post' => $post->load(['tags:id', 'seo']),
        ]);
    }

    public function update(UpdatePostRequest $request, Post $post, BlockSanitizer $sanitizer, BlockTextExtractor $text): RedirectResponse
    {
        $data = $this->preparedData($request, $sanitizer, $text);

        $post->update($data);
        $post->tags()->sync($request->input('tag_ids', []));

        User::whereKey($post->author_id)->first()?->ensureAuthorSlug();

        if ($seo = $request->input('seo')) {
            $post->seo()->updateOrCreate([], array_filter($seo));
        }

        return to_route('portal.admin.blog.posts.index')->with('success', 'Post updated.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);

        $post->delete();

        return to_route('portal.admin.blog.posts.index')->with('success', 'Post deleted.');
    }

    /**
     * A real, authenticated preview of the exact public template (M13
     * §29/§30) — never a public URL a draft slug could leak through.
     * Reachable regardless of status, so an editor can inspect a draft or
     * a not-yet-live scheduled post before it's real.
     */
    public function preview(Post $post, RelatedPostsService $relatedPosts, BlockHydrator $hydrator): Response
    {
        $this->authorize('view', $post);

        $post->load(['category:id,name,slug', 'author:id,name,slug,bio', 'tags:id,name,slug', 'seo']);
        $post->content = $hydrator->hydrate($post->content);

        return Inertia::render('Public/Blog/Show', [
            'seo' => $post->seoPayload("/blog/{$post->slug}"),
            'post' => $post,
            'related' => $post->isLive() ? $relatedPosts->forPost($post)->values() : collect(),
            'previous' => null,
            'next' => null,
            'isPreview' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function preparedData(StorePostRequest|UpdatePostRequest $request, BlockSanitizer $sanitizer, BlockTextExtractor $text): array
    {
        $data = $request->safe()->except(['tag_ids', 'seo']);

        $blocks = $sanitizer->sanitize(is_array($request->input('content')) ? $request->input('content') : []);
        $data['content'] = $blocks;
        $data['reading_time'] = $text->readingTimeMinutes($blocks);

        if (empty($data['excerpt'])) {
            $data['excerpt'] = $text->excerpt($blocks, 200);
        }

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }

    private function formProps(): array
    {
        return [
            'categories' => PostCategory::query()->orderBy('name')->get(['id', 'name']),
            'tags' => PostTag::query()->orderBy('name')->get(['id', 'name']),
            // Only staff who could plausibly author content — same
            // "no clients" boundary already enforced everywhere else a
            // staff picker appears (e.g. ProjectAssignmentController).
            'authors' => User::query()
                ->whereNull('client_id')
                ->orderBy('name')
                ->get(['id', 'name']),
            'services' => Service::published()->ordered()->get(['id', 'slug', 'name']),
            'projects' => Project::public()->ordered()->get(['id', 'slug', 'name']),
            'products' => Product::query()->active()->ordered()->get(['id', 'slug', 'name']),
            'testimonials' => Testimonial::published()->latest()->get(['id', 'author', 'company'])
                ->map(fn (Testimonial $t) => [
                    'id' => $t->id,
                    'name' => $t->company ? "{$t->author} ({$t->company})" : $t->author,
                ]),
            'forms' => Form::active()->orderBy('name')->get(['id', 'name']),
        ];
    }
}
