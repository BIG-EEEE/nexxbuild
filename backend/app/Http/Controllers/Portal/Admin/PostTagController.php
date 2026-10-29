<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePostTagRequest;
use App\Http\Requests\Admin\UpdatePostTagRequest;
use App\Models\PostTag;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PostTagController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', PostTag::class);

        return Inertia::render('Portal/Admin/Blog/Tags/Index', [
            'tags' => PostTag::query()->withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function store(StorePostTagRequest $request): RedirectResponse
    {
        PostTag::create($request->validated());

        return back()->with('success', 'Tag created.');
    }

    public function update(UpdatePostTagRequest $request, PostTag $post_tag): RedirectResponse
    {
        $post_tag->update($request->validated());

        return back()->with('success', 'Tag updated.');
    }

    public function destroy(PostTag $post_tag): RedirectResponse
    {
        $this->authorize('delete', $post_tag);

        $post_tag->delete();

        return back()->with('success', 'Tag deleted.');
    }
}
