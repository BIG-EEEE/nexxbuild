<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNavigationItemRequest;
use App\Http\Requests\Admin\UpdateNavigationItemRequest;
use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NavigationItemController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', NavigationItem::class);

        return Inertia::render('Portal/Admin/Navigation/Index', [
            'navigationItems' => NavigationItem::query()->ordered()->get(),
            // M17 — lets the admin pick an internal page instead of typing
            // its URL by hand; still just fills the existing free-text
            // `href` field, no schema change.
            'pages' => Page::published()->orderBy('title')->get(['id', 'title', 'slug']),
        ]);
    }

    public function store(StoreNavigationItemRequest $request): RedirectResponse
    {
        NavigationItem::create($request->validated());

        return back()->with('success', 'Navigation item added.');
    }

    public function update(UpdateNavigationItemRequest $request, NavigationItem $navigation): RedirectResponse
    {
        $navigation->update($request->validated());

        return back()->with('success', 'Navigation item updated.');
    }

    public function destroy(NavigationItem $navigation): RedirectResponse
    {
        $this->authorize('delete', $navigation);

        $navigation->delete();

        return back()->with('success', 'Navigation item removed.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', NavigationItem::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:navigation_items,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            NavigationItem::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }
}
