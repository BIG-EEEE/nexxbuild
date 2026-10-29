<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductCategoryRequest;
use App\Http\Requests\Admin\UpdateProductCategoryRequest;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductCategoryController extends Controller
{
    public function store(StoreProductCategoryRequest $request): RedirectResponse
    {
        ProductCategory::create($request->validated());

        return back()->with('success', 'Product category added.');
    }

    public function update(UpdateProductCategoryRequest $request, ProductCategory $product_category): RedirectResponse
    {
        $product_category->update($request->validated());

        return back()->with('success', 'Product category updated.');
    }

    public function destroy(ProductCategory $product_category): RedirectResponse
    {
        $this->authorize('delete', $product_category);

        $product_category->delete();

        return back()->with('success', 'Product category removed.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', ProductCategory::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:product_categories,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            ProductCategory::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }
}
