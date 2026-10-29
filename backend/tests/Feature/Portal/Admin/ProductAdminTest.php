<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Product;
use App\Models\ProductCategory;
use Tests\Feature\Portal\PortalTestCase;

class ProductAdminTest extends PortalTestCase
{
    public function test_guests_cannot_access_products(): void
    {
        $this->get('/portal/admin/commerce/products')->assertRedirect('/login');
    }

    public function test_a_super_admin_can_view_products(): void
    {
        Product::factory()->count(2)->create();

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/commerce/products')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Commerce/Products/Index')
                ->has('products', 2));
    }

    public function test_an_admin_can_create_a_product(): void
    {
        $response = $this->actingAs($this->admin())->post('/portal/admin/commerce/products', [
            'slug' => 'kmd-docs-pro',
            'name' => 'KMD Docs Pro',
            'product_type' => 'digital',
            'price' => 99,
            'currency' => 'GHS',
            'is_active' => true,
            'purchase_enabled' => false,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('products', ['slug' => 'kmd-docs-pro', 'name' => 'KMD Docs Pro']);
    }

    public function test_a_project_manager_cannot_manage_products(): void
    {
        $this->actingAs($this->projectManager())
            ->get('/portal/admin/commerce/products')
            ->assertForbidden();
    }

    public function test_a_developer_cannot_manage_products(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/commerce/products')
            ->assertForbidden();
    }

    public function test_a_client_cannot_manage_products(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/commerce/products')
            ->assertForbidden();
    }

    public function test_the_slug_must_be_unique(): void
    {
        Product::factory()->create(['slug' => 'kmd-docs-pro']);

        $this->actingAs($this->admin())
            ->post('/portal/admin/commerce/products', [
                'slug' => 'kmd-docs-pro',
                'name' => 'Another Product',
                'product_type' => 'digital',
                'price' => 49,
                'currency' => 'GHS',
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_sale_price_must_be_less_than_price(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/commerce/products', [
                'slug' => 'discounted',
                'name' => 'Discounted product',
                'product_type' => 'digital',
                'price' => 50,
                'sale_price' => 60,
                'currency' => 'GHS',
            ])
            ->assertSessionHasErrors('sale_price');
    }

    public function test_an_admin_can_update_a_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->put("/portal/admin/commerce/products/{$product->slug}", [
                'slug' => $product->slug,
                'name' => 'Renamed product',
                'product_type' => 'digital',
                'price' => $product->price,
                'currency' => $product->currency,
            ])
            ->assertRedirect();

        $this->assertSame('Renamed product', $product->fresh()->name);
    }

    public function test_an_admin_can_delete_a_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/commerce/products/{$product->slug}")
            ->assertRedirect();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_media_paths_are_stored_as_submitted(): void
    {
        $this->actingAs($this->admin())->post('/portal/admin/commerce/products', [
            'slug' => 'with-media',
            'name' => 'With media',
            'product_type' => 'digital',
            'price' => 20,
            'currency' => 'GHS',
            'featured_image' => '/storage/media/product.jpg',
            'gallery' => ['/storage/media/one.jpg', '/storage/media/two.jpg'],
        ]);

        $product = Product::query()->where('slug', 'with-media')->firstOrFail();
        $this->assertSame('/storage/media/product.jpg', $product->featured_image);
        $this->assertSame(['/storage/media/one.jpg', '/storage/media/two.jpg'], $product->gallery);
    }

    public function test_product_categories_can_be_managed(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/commerce/product-categories', [
                'slug' => 'digital-products',
                'name' => 'Digital Products',
                'is_active' => true,
                'order' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('product_categories', ['slug' => 'digital-products']);
    }

    public function test_a_developer_cannot_manage_product_categories(): void
    {
        $category = ProductCategory::factory()->create();

        $this->actingAs($this->developer())
            ->delete("/portal/admin/commerce/product-categories/{$category->slug}")
            ->assertForbidden();
    }
}
