<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\PricingPlan;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Product::class);

        return Inertia::render('Portal/Admin/Commerce/Products/Index', [
            'products' => Product::query()
                ->with('category:id,name')
                ->withCount('orderItems')
                ->ordered()
                ->get(),
            'categories' => ProductCategory::query()->ordered()->get(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Product::class);

        return Inertia::render('Portal/Admin/Commerce/Products/Form', $this->formLookups());
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['seo']);
        $product = Product::create($data);

        if ($seo = $request->input('seo')) {
            $product->seo()->create(array_filter($seo));
        }

        return to_route('portal.admin.commerce.products.edit', $product)->with('success', 'Product created.');
    }

    public function edit(Product $product): Response
    {
        $this->authorize('update', $product);

        return Inertia::render('Portal/Admin/Commerce/Products/Form', [
            'product' => $product->load('seo'),
            ...$this->formLookups(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->safe()->except(['seo']);
        $product->update($data);

        if ($seo = $request->input('seo')) {
            $product->seo()->updateOrCreate([], array_filter($seo));
        }

        return to_route('portal.admin.commerce.products.edit', $product)->with('success', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $product->delete();

        return to_route('portal.admin.commerce.products.index')->with('success', 'Product removed.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Product::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:products,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            Product::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formLookups(): array
    {
        return [
            'categories' => ProductCategory::query()->orderBy('name')->get(),
            'pricingPlans' => PricingPlan::query()->orderBy('name')->get(['id', 'name']),
        ];
    }
}
