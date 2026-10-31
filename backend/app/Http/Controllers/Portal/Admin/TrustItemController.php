<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTrustItemRequest;
use App\Http\Requests\Admin\UpdateTrustItemRequest;
use App\Models\TrustItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrustItemController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', TrustItem::class);

        return Inertia::render('Portal/Admin/TrustItems/Index', [
            'trustItems' => TrustItem::query()->ordered()->get(),
            'icons' => StoreTrustItemRequest::ICONS,
        ]);
    }

    public function store(StoreTrustItemRequest $request): RedirectResponse
    {
        TrustItem::create($request->validated());

        return back()->with('success', 'Trust item added.');
    }

    public function update(UpdateTrustItemRequest $request, TrustItem $trust_item): RedirectResponse
    {
        $trust_item->update($request->validated());

        return back()->with('success', 'Trust item updated.');
    }

    public function destroy(TrustItem $trust_item): RedirectResponse
    {
        $this->authorize('delete', $trust_item);

        $trust_item->delete();

        return back()->with('success', 'Trust item removed.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', TrustItem::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:trust_items,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            TrustItem::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }
}
