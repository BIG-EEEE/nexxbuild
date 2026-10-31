<?php

namespace Tests\Feature\Commerce;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_shop_index_only_lists_active_products(): void
    {
        $active = Product::factory()->create(['is_active' => true]);
        Product::factory()->inactive()->create();

        $this->get('/shop')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Shop')
                ->has('products', 1)
                ->where('products.0.slug', $active->slug));
    }

    public function test_the_shop_index_shows_an_empty_state_with_no_products(): void
    {
        $this->get('/shop')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Shop')
                ->has('products', 0));
    }

    public function test_a_product_detail_page_is_visible_when_active(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->get("/shop/{$product->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/ProductShow')
                ->where('product.slug', $product->slug));
    }

    public function test_an_inactive_product_is_not_accessible(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->get("/shop/{$product->slug}")->assertNotFound();
    }

    public function test_a_missing_product_slug_returns_404(): void
    {
        $this->get('/shop/does-not-exist')->assertNotFound();
    }

    public function test_the_product_detail_page_carries_seo_data(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->get("/shop/{$product->slug}")
            ->assertInertia(fn ($page) => $page->has('seo'));
    }
}
