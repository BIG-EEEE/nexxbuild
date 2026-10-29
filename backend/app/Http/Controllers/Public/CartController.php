<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCartItemRequest;
use App\Models\Product;
use App\Services\Commerce\CartService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function show(): Response
    {
        return Inertia::render('Public/Cart', [
            'items' => $this->cart->items(),
            'subtotal' => $this->cart->subtotal(),
            'currency' => $this->cart->currency(),
        ]);
    }

    public function store(StoreCartItemRequest $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $result = $this->cart->add($product, $request->validated('quantity'));

        if (! $result['ok']) {
            return back()->with('error', $result['error']);
        }

        return back()->with('success', "{$product->name} added to your cart.");
    }

    public function update(StoreCartItemRequest $request, Product $product): RedirectResponse
    {
        $this->cart->updateQuantity($product, $request->validated('quantity'));

        return back();
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->cart->remove($product);

        return back()->with('success', 'Item removed from your cart.');
    }
}
