<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Inertia\Inertia;
use Inertia\Response;

class ShopController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Public/Shop', [
            'seo' => [
                'title' => 'Products',
                'description' => 'Software and products built by Kwesi Moore Digital.',
                'path' => '/shop',
            ],
            'products' => Product::query()
                ->active()
                ->with('category:id,name,slug')
                ->ordered()
                ->get(),
            'categories' => ProductCategory::query()->active()->ordered()->get(),
        ]);
    }

    public function show(Product $product): Response
    {
        // Inactive products are never publicly resolvable, regardless of
        // how someone reached the URL (M11 §35) — same discipline as
        // Project's `scopePublic()`.
        abort_unless($product->is_active, 404);

        $related = Product::query()
            ->active()
            ->where('id', '!=', $product->id)
            ->when($product->product_category_id, fn ($query) => $query->where('product_category_id', $product->product_category_id))
            ->ordered()
            ->limit(3)
            ->get();

        return Inertia::render('Public/ProductShow', [
            'seo' => $product->seoPayload("/shop/{$product->slug}"),
            'product' => $product->load('category:id,name,slug'),
            'relatedProducts' => $related,
        ]);
    }
}
