<?php

namespace Tests\Feature\Commerce;

use App\Models\Product;
use App\Services\Commerce\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_can_be_added_to_the_cart(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);

        $this->post("/cart/items/{$product->slug}", ['quantity' => 2])->assertRedirect();

        $this->get('/cart')->assertInertia(fn ($page) => $page
            ->component('Public/Cart')
            ->has('items', 1)
            ->where('items.0.quantity', 2));
    }

    public function test_a_non_purchasable_product_cannot_be_added(): void
    {
        $product = Product::factory()->notPurchasable()->create();

        $this->post("/cart/items/{$product->slug}", ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->get('/cart')->assertInertia(fn ($page) => $page->has('items', 0));
    }

    public function test_adding_the_same_product_twice_increments_the_quantity(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);

        $this->post("/cart/items/{$product->slug}", ['quantity' => 1]);
        $this->post("/cart/items/{$product->slug}", ['quantity' => 2]);

        $this->get('/cart')->assertInertia(fn ($page) => $page
            ->has('items', 1)
            ->where('items.0.quantity', 3));
    }

    public function test_quantity_is_capped_at_twenty(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);

        $this->post("/cart/items/{$product->slug}", ['quantity' => 15]);
        $this->post("/cart/items/{$product->slug}", ['quantity' => 15]);

        $this->get('/cart')->assertInertia(fn ($page) => $page->where('items.0.quantity', 20));
    }

    public function test_mixing_currencies_is_rejected(): void
    {
        $ghs = Product::factory()->create(['purchase_enabled' => true, 'currency' => 'GHS']);
        $usd = Product::factory()->create(['purchase_enabled' => true, 'currency' => 'USD']);

        $this->post("/cart/items/{$ghs->slug}", ['quantity' => 1]);
        $this->post("/cart/items/{$usd->slug}", ['quantity' => 1])->assertSessionHas('error');

        $this->get('/cart')->assertInertia(fn ($page) => $page->has('items', 1));
    }

    public function test_the_quantity_of_a_line_can_be_updated(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->post("/cart/items/{$product->slug}", ['quantity' => 1]);

        $this->patch("/cart/items/{$product->slug}", ['quantity' => 5])->assertRedirect();

        $this->get('/cart')->assertInertia(fn ($page) => $page->where('items.0.quantity', 5));
    }

    public function test_a_line_can_be_removed(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->post("/cart/items/{$product->slug}", ['quantity' => 1]);

        $this->delete("/cart/items/{$product->slug}")->assertRedirect();

        $this->get('/cart')->assertInertia(fn ($page) => $page->has('items', 0));
    }

    public function test_the_subtotal_is_computed_from_live_product_prices(): void
    {
        $a = Product::factory()->create(['purchase_enabled' => true, 'price' => '25.00', 'currency' => 'GHS']);
        $b = Product::factory()->create(['purchase_enabled' => true, 'price' => '10.00', 'currency' => 'GHS']);

        $this->post("/cart/items/{$a->slug}", ['quantity' => 2]);
        $this->post("/cart/items/{$b->slug}", ['quantity' => 3]);

        $this->get('/cart')->assertInertia(fn ($page) => $page->where('subtotal', '80.00'));
    }

    public function test_the_header_badge_count_does_not_include_a_since_deleted_product(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->post("/cart/items/{$product->slug}", ['quantity' => 3]);

        $product->delete();

        $this->assertSame(0, app(CartService::class)->count());
        $this->get('/cart')->assertInertia(fn ($page) => $page->has('items', 0));
    }

    public function test_checkout_is_treated_as_empty_when_its_only_line_is_a_deleted_product(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->post("/cart/items/{$product->slug}", ['quantity' => 1]);

        $product->delete();

        $this->get('/checkout')->assertRedirect('/cart');
    }

    public function test_the_header_badge_count_drops_a_product_made_inactive_after_adding(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->post("/cart/items/{$product->slug}", ['quantity' => 2]);

        $product->update(['is_active' => false]);

        $this->assertSame(0, app(CartService::class)->count());
    }
}
