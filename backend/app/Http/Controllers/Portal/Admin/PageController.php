<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePageRequest;
use App\Http\Requests\Admin\UpdatePageRequest;
use App\Models\Form;
use App\Models\Page;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\Blog\BlockHydrator;
use App\Support\Blog\BlockSanitizer;
use App\Support\Blog\BlockTextExtractor;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The M17 Page CMS admin — mirrors PostController exactly (same
 * BlockSanitizer/BlockHydrator/BlockTextExtractor, same authenticated
 * preview pattern) rather than a second content-editing architecture.
 */
class PageController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Page::class);

        return Inertia::render('Portal/Admin/Pages/Index', [
            'pages' => Page::query()
                ->with('author:id,name')
                ->latest('updated_at')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Page::class);

        return Inertia::render('Portal/Admin/Pages/Form', $this->formProps());
    }

    public function store(StorePageRequest $request, BlockSanitizer $sanitizer): RedirectResponse
    {
        $data = $this->preparedData($request, $sanitizer);

        $page = Page::create($data);

        if ($seo = $request->input('seo')) {
            $page->seo()->create(array_filter($seo));
        }

        return to_route('portal.admin.pages.index')->with('success', 'Page created.');
    }

    public function edit(Page $page): Response
    {
        $this->authorize('update', $page);

        return Inertia::render('Portal/Admin/Pages/Form', [
            ...$this->formProps(),
            'page' => $page->load('seo'),
        ]);
    }

    public function update(UpdatePageRequest $request, Page $page, BlockSanitizer $sanitizer): RedirectResponse
    {
        $data = $this->preparedData($request, $sanitizer);

        $page->update($data);

        if ($seo = $request->input('seo')) {
            $page->seo()->updateOrCreate([], array_filter($seo));
        }

        return to_route('portal.admin.pages.index')->with('success', 'Page updated.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $this->authorize('delete', $page);

        $page->delete();

        return to_route('portal.admin.pages.index')->with('success', 'Page deleted.');
    }

    /**
     * A real, authenticated preview of the exact public template — never a
     * public URL a draft slug could leak through. Reachable regardless of
     * status, same posture as PostController::preview().
     */
    public function preview(Page $page, BlockHydrator $hydrator): Response
    {
        $this->authorize('view', $page);

        $page->load('seo', 'author:id,name');
        $page->content = $hydrator->hydrate($page->content);

        return Inertia::render('Public/Page', [
            'seo' => $page->seoPayload("/{$page->slug}"),
            'page' => $page,
            'isPreview' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function preparedData(StorePageRequest|UpdatePageRequest $request, BlockSanitizer $sanitizer): array
    {
        $data = $request->safe()->except(['seo']);

        $blocks = $sanitizer->sanitize(is_array($request->input('content')) ? $request->input('content') : []);
        $data['content'] = $blocks;

        if (empty($data['excerpt']) && $blocks !== []) {
            $data['excerpt'] = app(BlockTextExtractor::class)->excerpt($blocks, 200);
        }

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }

    private function formProps(): array
    {
        return [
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
