<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePricingCategoryRequest;
use App\Http\Requests\Admin\UpdatePricingCategoryRequest;
use App\Models\PricingCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PricingCategoryController extends Controller
{
    public function store(StorePricingCategoryRequest $request): RedirectResponse
    {
        PricingCategory::create($request->validated());

        return back()->with('success', 'Pricing category added.');
    }

    public function update(UpdatePricingCategoryRequest $request, PricingCategory $pricing_category): RedirectResponse
    {
        $pricing_category->update($request->validated());

        return back()->with('success', 'Pricing category updated.');
    }

    public function destroy(PricingCategory $pricing_category): RedirectResponse
    {
        $this->authorize('delete', $pricing_category);

        $pricing_category->delete();

        return back()->with('success', 'Pricing category removed.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', PricingCategory::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:pricing_categories,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            PricingCategory::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }
}
