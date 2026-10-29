<?php

namespace Tests\Feature\Commerce;

use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function enablePayments(): void
    {
        PaymentSetting::forProvider('paystack')->update([
            'enabled' => true,
            'secret_key' => 'sk_test_secret',
            'public_key' => 'pk_test_public',
        ]);
    }

    private function addToCart(Product $product, int $quantity = 1): void
    {
        $this->post("/cart/items/{$product->slug}", ['quantity' => $quantity])->assertRedirect();
    }

    public function test_checkout_redirects_to_the_cart_when_empty(): void
    {
        $this->enablePayments();

        $this->get('/checkout')->assertRedirect('/cart');
    }

    public function test_checkout_requires_valid_customer_input(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->enablePayments();
        $this->addToCart($product);

        $this->post('/checkout', [])
            ->assertSessionHasErrors(['customer_name', 'customer_email']);
    }

    public function test_checkout_is_blocked_when_payments_are_disabled(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        PaymentSetting::forProvider('paystack')->update(['enabled' => false]);
        $this->addToCart($product);

        $response = $this->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_the_flash_error_is_actually_visible_to_the_inertia_page(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        PaymentSetting::forProvider('paystack')->update(['enabled' => false]);
        $this->addToCart($product);

        $this->from('/checkout')->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ])->assertRedirect('/checkout');

        $this->get('/checkout')
            ->assertInertia(fn ($page) => $page->where('flash.error', "Payments aren't available right now — please try again shortly."));
    }

    public function test_a_pending_order_is_created_with_server_calculated_totals(): void
    {
        $product = Product::factory()->create([
            'purchase_enabled' => true,
            'price' => '150.00',
            'currency' => 'GHS',
        ]);
        $this->enablePayments();
        $this->addToCart($product, 3);

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => [
                    'authorization_url' => 'https://checkout.paystack.com/abc123',
                    'reference' => 'kmd-ref-abc123',
                ],
            ]),
        ]);

        $response = $this->post('/checkout', [
            // Attempting to smuggle a client-controlled price/total — must be ignored entirely.
            'price' => '1.00',
            'total' => '1.00',
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $this->assertSame('450.00', $order->total);
        $this->assertSame('450.00', $order->subtotal);
        $this->assertSame(3, $order->items->first()->quantity);
        $this->assertSame('150.00', $order->items->first()->unit_price);
        $response->assertRedirect('https://checkout.paystack.com/abc123');
    }

    public function test_checkout_supports_multiple_distinct_products_in_one_order(): void
    {
        $a = Product::factory()->create(['purchase_enabled' => true, 'price' => '50.00', 'currency' => 'GHS']);
        $b = Product::factory()->create(['purchase_enabled' => true, 'price' => '30.00', 'currency' => 'GHS']);
        $this->enablePayments();
        $this->addToCart($a, 1);
        $this->addToCart($b, 2);

        Http::fake([
            'api.paystack.co/*' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/multi', 'reference' => 'multi-ref'],
            ]),
        ]);

        $this->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $order = Order::query()->first();
        $this->assertSame('110.00', $order->total);
        $this->assertCount(2, $order->items);
    }

    public function test_checkout_ignores_a_client_submitted_price_field_entirely(): void
    {
        $product = Product::factory()->create([
            'purchase_enabled' => true,
            'price' => '80.00',
        ]);
        $this->enablePayments();
        $this->addToCart($product);

        Http::fake([
            'api.paystack.co/*' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/x', 'reference' => 'ref-x'],
            ]),
        ]);

        $this->post('/checkout', [
            'total' => '0.01',
            'customer_name' => 'Kojo Mensah',
            'customer_email' => 'kojo@example.com',
        ]);

        $this->assertSame('80.00', Order::query()->first()->total);
    }

    public function test_a_successful_checkout_clears_the_cart(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->enablePayments();
        $this->addToCart($product);

        Http::fake([
            'api.paystack.co/*' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/x', 'reference' => 'ref-x'],
            ]),
        ]);

        $this->post('/checkout', [
            'customer_name' => 'Kojo Mensah',
            'customer_email' => 'kojo@example.com',
        ]);

        $this->get('/cart')->assertInertia(fn ($page) => $page->has('items', 0));
    }

    public function test_a_failed_payment_initialization_returns_the_customer_to_checkout(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->enablePayments();
        $this->addToCart($product);

        Http::fake([
            'api.paystack.co/*' => Http::response(['status' => false, 'message' => 'Bad request'], 400),
        ]);

        $response = $this->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $response->assertRedirect('/checkout');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_a_gateway_connection_failure_fails_gracefully_instead_of_500ing(): void
    {
        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->enablePayments();
        $this->addToCart($product);

        Http::fake(function () {
            throw new ConnectionException('Could not resolve host.');
        });

        $response = $this->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $response->assertRedirect('/checkout');
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 0);
    }
}
