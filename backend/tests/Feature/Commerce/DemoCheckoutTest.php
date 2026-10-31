<?php

namespace Tests\Feature\Commerce;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Covers the DemoPaymentGateway bypass (M17.2) — checkout must still work
 * end to end with no PaymentSetting configured and no network call ever
 * made to a real provider, while a normal (non-demo) install is completely
 * unaffected.
 */
class DemoCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        config(['demo.enabled' => false]);

        parent::tearDown();
    }

    private function addToCart(Product $product, int $quantity = 1): void
    {
        $this->post("/cart/items/{$product->slug}", ['quantity' => $quantity])->assertRedirect();
    }

    public function test_checkout_works_in_demo_mode_with_no_payment_provider_configured(): void
    {
        config(['demo.enabled' => true]);

        $this->assertNull(PaymentSetting::active());

        $product = Product::factory()->create(['purchase_enabled' => true, 'price' => '100.00', 'currency' => 'GHS']);
        $this->addToCart($product);

        Http::fake(function () {
            $this->fail('No real payment gateway HTTP call should ever be made in demo mode.');
        });

        $response = $this->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $this->assertSame('demo', $order->payment_provider);

        $payment = Payment::query()->first();
        $this->assertSame('demo', $payment->provider);
        $this->assertStringStartsWith('DEMO-', $payment->reference);

        $response->assertRedirect(route('checkout.demo-pay', ['reference' => $payment->reference]));
    }

    public function test_the_simulated_payment_page_renders(): void
    {
        config(['demo.enabled' => true]);

        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->addToCart($product);

        $this->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $reference = Payment::query()->first()->reference;

        $this->get(route('checkout.demo-pay', ['reference' => $reference]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/DemoPayment')
                ->where('reference', $reference)
            );
    }

    public function test_confirming_the_simulated_payment_marks_the_order_paid(): void
    {
        config(['demo.enabled' => true]);

        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->addToCart($product);

        $this->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $payment = Payment::query()->first();

        $this->get(route('checkout.callback', ['reference' => $payment->reference]))
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $payment->order->fresh()->payment_status);
    }

    public function test_the_demo_payment_page_404s_outside_demo_mode(): void
    {
        config(['demo.enabled' => false]);

        $this->get(route('checkout.demo-pay', ['reference' => 'DEMO-ANYTHING']))
            ->assertNotFound();
    }

    public function test_checkout_still_requires_a_configured_provider_outside_demo_mode(): void
    {
        config(['demo.enabled' => false]);

        $product = Product::factory()->create(['purchase_enabled' => true]);
        $this->addToCart($product);

        $response = $this->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
    }
}
