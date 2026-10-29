<?php

namespace App\Services\Commerce;

use App\Models\Product;
use Illuminate\Support\Facades\Session;

/**
 * A session-backed cart — no `carts`/`cart_items` tables, since the cart
 * only ever needs to survive the current browser session (guest checkout
 * already exists for the order itself). Stored as a flat product-id
 * quantity map; every line is re-hydrated from the live Product at read
 * time, so price is never trusted from a stale session value.
 */
class CartService
{
    private const SESSION_KEY = 'cart';

    /**
     * @return array{ok: true}|array{ok: false, error: string}
     */
    public function add(Product $product, int $quantity): array
    {
        if (! $product->isPurchasable()) {
            return ['ok' => false, 'error' => "{$product->name} isn't available for purchase."];
        }

        $existingCurrency = $this->currency();

        if ($existingCurrency !== null && $existingCurrency !== $product->currency) {
            return ['ok' => false, 'error' => 'Your cart already contains items in a different currency — check out or clear your cart first.'];
        }

        $cart = $this->raw();
        $cart[$product->id] = min(20, ($cart[$product->id] ?? 0) + $quantity);
        $this->put($cart);

        return ['ok' => true];
    }

    public function updateQuantity(Product $product, int $quantity): void
    {
        $cart = $this->raw();

        if ($quantity <= 0) {
            unset($cart[$product->id]);
        } else {
            $cart[$product->id] = min(20, $quantity);
        }

        $this->put($cart);
    }

    public function remove(Product $product): void
    {
        $cart = $this->raw();
        unset($cart[$product->id]);
        $this->put($cart);
    }

    public function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    public function isEmpty(): bool
    {
        return $this->items() === [];
    }

    /**
     * Derived from items(), not the raw session map — a line whose product
     * was since deleted, deactivated, or made non-purchasable must never
     * inflate the header badge with a count the cart page won't show.
     */
    public function count(): int
    {
        return array_sum(array_column($this->items(), 'quantity'));
    }

    /**
     * @return list<array{product: Product, quantity: int, subtotal: string}>
     */
    public function items(): array
    {
        $cart = $this->raw();

        if ($cart === []) {
            return [];
        }

        $products = Product::query()->whereIn('id', array_keys($cart))->active()->get()->keyBy('id');

        $lines = [];
        foreach ($cart as $productId => $quantity) {
            $product = $products->get($productId);

            if (! $product || ! $product->isPurchasable()) {
                continue;
            }

            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => bcmul($product->currentPrice(), (string) $quantity, 2),
            ];
        }

        return $lines;
    }

    public function subtotal(): string
    {
        return array_reduce(
            $this->items(),
            fn (string $total, array $line) => bcadd($total, $line['subtotal'], 2),
            '0.00',
        );
    }

    public function currency(): ?string
    {
        $items = $this->items();

        return $items === [] ? null : $items[0]['product']->currency;
    }

    /**
     * @return array<int, int>
     */
    private function raw(): array
    {
        /** @var array<int, int> $cart */
        $cart = Session::get(self::SESSION_KEY, []);

        return $cart;
    }

    /**
     * @param  array<int, int>  $cart
     */
    private function put(array $cart): void
    {
        Session::put(self::SESSION_KEY, $cart);
    }
}
