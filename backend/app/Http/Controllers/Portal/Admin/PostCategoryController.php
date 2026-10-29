<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePostCategoryRequest;
use App\Http\Requests\Admin\UpdatePostCategoryRequest;
use App\Models\PostCategory;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PostCategoryController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', PostCategory::class);

        return Inertia::render('Portal/Admin/Blog/Categories/Index', [
            'categories' => PostCategory::query()
                ->withCount('posts')
                ->with('seo')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(StorePostCategoryRequest $request): RedirectResponse
    {
        $category = PostCategory::create($request->safe()->except('seo'));

        if ($seo = $request->input('seo')) {
            $category->seo()->create(array_filter($seo));
        }

        return back()->with('success', 'Category created.');
    }

    public function update(UpdatePostCategoryRequest $request, PostCategory $post_category): RedirectResponse
    {
        $post_category->update($request->safe()->except('seo'));

        if ($seo = $request->input('seo')) {
            $post_category->seo()->updateOrCreate([], array_filter($seo));
        }

        return back()->with('success', 'Category updated.');
    }

    public function destroy(PostCategory $post_category): RedirectResponse
    {
        $this->authorize('delete', $post_category);

        $post_category->delete();

        return back()->with('success', 'Category deleted.');
    }
}
