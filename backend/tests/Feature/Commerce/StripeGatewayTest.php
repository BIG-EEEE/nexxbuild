<?php

namespace Tests\Feature\Commerce;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Product;
use App\Services\Payments\PaymentGatewayFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StripeGatewayTest extends TestCase
{
    use RefreshDatabase;

    private function configureStripe(): void
    {
        PaymentSetting::forProvider('stripe')->update([
            'enabled' => true,
            'secret_key' => 'sk_test_stripe',
            'public_key' => 'pk_test_stripe',
            'webhook_secret' => 'whsec_test',
            'currency' => 'USD',
        ]);
    }

    public function test_initializing_a_stripe_session_returns_the_hosted_checkout_url(): void
    {
        $this->configureStripe();
        $order = Order::factory()->create(['total' => '99.00', 'currency' => 'USD']);

        Http::fake([
            'api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_abc123',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_abc123',
            ]),
        ]);

        $gateway = PaymentGatewayFactory::forProvider('stripe');
        $result = $gateway->initialize($order, 'https://example.test/checkout/callback');

        $this->assertTrue($result->successful);
        $this->assertSame('https://checkout.stripe.com/c/pay/cs_test_abc123', $result->authorizationUrl);
        $this->assertSame('cs_test_abc123', $result->reference);

        Http::assertSent(function ($request) {
            return str_contains((string) $request->url(), 'checkout/sessions')
                && $request['line_items'][0]['price_data']['unit_amount'] === 9900;
        });
    }

    public function test_a_failed_stripe_initialization_is_reported_gracefully(): void
    {
        $this->configureStripe();
        $order = Order::factory()->create();

        Http::fake([
            'api.stripe.com/*' => Http::response(['error' => ['message' => 'Invalid API key']], 401),
        ]);

        $result = PaymentGatewayFactory::forProvider('stripe')->initialize($order, 'https://example.test/callback');

        $this->assertFalse($result->successful);
    }

    public function test_verifying_a_paid_session_returns_paid(): void
    {
        $this->configureStripe();

        Http::fake([
            'api.stripe.com/v1/checkout/sessions/cs_test_abc123' => Http::response([
                'id' => 'cs_test_abc123',
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 9900,
                'currency' => 'usd',
            ]),
        ]);

        $result = PaymentGatewayFactory::forProvider('stripe')->verify('cs_test_abc123');

        $this->assertSame(PaymentStatus::Paid, $result->status);
        $this->assertSame('99', $result->amount);
        $this->assertSame('USD', $result->currency);
    }

    public function test_verifying_an_expired_session_returns_failed(): void
    {
        $this->configureStripe();

        Http::fake([
            'api.stripe.com/*' => Http::response([
                'status' => 'expired',
                'payment_status' => 'unpaid',
            ]),
        ]);

        $result = PaymentGatewayFactory::forProvider('stripe')->verify('cs_test_expired');

        $this->assertSame(PaymentStatus::Failed, $result->status);
    }

    public function test_verifying_an_open_session_returns_pending(): void
    {
        $this->configureStripe();

        Http::fake([
            'api.stripe.com/*' => Http::response([
                'status' => 'open',
                'payment_status' => 'unpaid',
            ]),
        ]);

        $result = PaymentGatewayFactory::forProvider('stripe')->verify('cs_test_open');

        $this->assertSame(PaymentStatus::Pending, $result->status);
    }

    public function test_a_correctly_signed_stripe_webhook_marks_the_order_paid(): void
    {
        $this->configureStripe();

        $order = Order::factory()->create(['status' => OrderStatus::Pending, 'payment_status' => PaymentStatus::Pending]);
        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'provider' => 'stripe',
            'reference' => 'cs_test_webhook1',
            'status' => PaymentStatus::Pending,
        ]);

        Http::fake([
            'api.stripe.com/v1/checkout/sessions/cs_test_webhook1' => Http::response([
                'status' => 'complete',
                'payment_status' => 'paid',
                'amount_total' => 9900,
                'currency' => 'usd',
            ]),
        ]);

        $body = json_encode([
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'cs_test_webhook1']],
        ]);
        $timestamp = time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$body}", 'whsec_test');

        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'HTTP_stripe-signature' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->order->fresh()->payment_status);
    }

    public function test_a_stripe_webhook_with_an_invalid_signature_is_rejected(): void
    {
        $this->configureStripe();

        $body = json_encode(['type' => 'checkout.session.completed']);

        $this->call('POST', '/webhooks/stripe', [], [], [], [
            'HTTP_stripe-signature' => 't=123,v1=not-the-real-signature',
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertStatus(400);
    }

    public function test_a_paystack_webhook_still_verifies_correctly_when_stripe_is_the_active_provider(): void
    {
        // Regression: gateway resolution must come from the payment's own
        // recorded provider, not "whichever provider is active now."
        PaymentSetting::forProvider('paystack')->update([
            'enabled' => false,
            'secret_key' => 'sk_test_paystack',
        ]);
        $this->configureStripe(); // stripe becomes the active provider

        $order = Order::factory()->create(['status' => OrderStatus::Pending, 'payment_status' => PaymentStatus::Pending]);
        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'provider' => 'paystack',
            'reference' => 'psk-ref-stale',
            'status' => PaymentStatus::Pending,
        ]);

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'success', 'amount' => 9900, 'currency' => 'GHS'],
            ]),
        ]);

        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => 'psk-ref-stale']]);
        $signature = hash_hmac('sha512', $body, 'sk_test_paystack');

        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'HTTP_x-paystack-signature' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->order->fresh()->payment_status);
    }

    public function test_stripe_becomes_the_active_provider_for_checkout_when_enabled(): void
    {
        $this->configureStripe();
        $product = Product::factory()->create(['purchase_enabled' => true, 'price' => '40.00', 'currency' => 'USD']);
        $this->post("/cart/items/{$product->slug}", ['quantity' => 1]);

        Http::fake([
            'api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_checkout',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_checkout',
            ]),
        ]);

        $response = $this->post('/checkout', [
            'customer_name' => 'Ama Boateng',
            'customer_email' => 'ama@example.com',
        ]);

        $response->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_checkout');
        $this->assertDatabaseHas('payments', ['provider' => 'stripe', 'reference' => 'cs_test_checkout']);
    }
}
