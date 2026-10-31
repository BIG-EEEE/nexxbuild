<?php

namespace Tests\Feature\Commerce;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function configureGateway(): void
    {
        PaymentSetting::forProvider('paystack')->update([
            'enabled' => true,
            'secret_key' => 'sk_test_secret',
            'public_key' => 'pk_test_public',
        ]);
    }

    private function paidOrderWithPayment(string $reference = 'kmd-ref-1'): Payment
    {
        $order = Order::factory()->create([
            'total' => '150.00',
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
        ]);

        return Payment::factory()->create([
            'order_id' => $order->id,
            'reference' => $reference,
            'status' => PaymentStatus::Pending,
        ]);
    }

    public function test_a_successful_callback_marks_the_order_paid_and_redirects_to_the_receipt(): void
    {
        $this->configureGateway();
        $payment = $this->paidOrderWithPayment();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'success', 'amount' => 15000, 'currency' => 'GHS'],
            ]),
        ]);

        $response = $this->get("/checkout/callback?reference={$payment->reference}");

        $payment->order->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->order->payment_status);
        $this->assertSame(OrderStatus::Processing, $payment->order->status);
        $response->assertRedirect();
        $this->assertStringContainsString('/receipt/', $response->headers->get('Location'));
        $this->assertStringContainsString('signature=', $response->headers->get('Location'));
    }

    public function test_a_failed_callback_marks_the_payment_and_order_failed(): void
    {
        $this->configureGateway();
        $payment = $this->paidOrderWithPayment();

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'failed'],
            ]),
        ]);

        $this->get("/checkout/callback?reference={$payment->reference}");

        $payment->order->refresh();
        $this->assertSame(PaymentStatus::Failed, $payment->order->payment_status);
    }

    public function test_a_callback_that_cannot_reach_the_gateway_leaves_the_order_pending_not_failed(): void
    {
        $this->configureGateway();
        $payment = $this->paidOrderWithPayment();

        Http::fake(function () {
            throw new ConnectionException('Could not resolve host.');
        });

        $this->get("/checkout/callback?reference={$payment->reference}")->assertRedirect();

        $this->assertSame(PaymentStatus::Pending, $payment->order->fresh()->payment_status);
    }

    public function test_a_callback_for_an_unknown_reference_redirects_to_the_shop_without_error(): void
    {
        $this->configureGateway();

        $this->get('/checkout/callback?reference=does-not-exist')
            ->assertRedirect('/shop')
            ->assertSessionHas('error');
    }

    public function test_a_webhook_with_an_invalid_signature_is_rejected(): void
    {
        $this->configureGateway();

        $this->postJson('/webhooks/paystack', ['event' => 'charge.success'], [
            'x-paystack-signature' => 'not-the-real-signature',
        ])->assertStatus(400);
    }

    public function test_a_correctly_signed_webhook_marks_the_order_paid(): void
    {
        $this->configureGateway();
        $payment = $this->paidOrderWithPayment('webhook-ref-1');

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'success', 'amount' => 15000, 'currency' => 'GHS'],
            ]),
        ]);

        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->reference]]);
        $signature = hash_hmac('sha512', $body, 'sk_test_secret');

        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'HTTP_x-paystack-signature' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->order->fresh()->payment_status);
    }

    public function test_a_duplicate_webhook_does_not_reprocess_an_already_paid_order(): void
    {
        $this->configureGateway();
        $payment = $this->paidOrderWithPayment('webhook-ref-2');

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'success', 'amount' => 15000, 'currency' => 'GHS'],
            ]),
        ]);

        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->reference]]);
        $signature = hash_hmac('sha512', $body, 'sk_test_secret');

        $headers = ['HTTP_x-paystack-signature' => $signature, 'CONTENT_TYPE' => 'application/json'];

        $this->call('POST', '/webhooks/paystack', [], [], [], $headers, $body)->assertOk();
        $firstPaidAt = $payment->order->fresh()->updated_at;

        // Re-deliver the identical webhook — must be a safe no-op.
        $this->call('POST', '/webhooks/paystack', [], [], [], $headers, $body)->assertOk();

        $this->assertSame(1, Payment::query()->where('order_id', $payment->order_id)->count());
        $this->assertSame(PaymentStatus::Paid, $payment->order->fresh()->payment_status);
        $this->assertEquals($firstPaidAt, $payment->order->fresh()->updated_at);
    }

    public function test_a_webhook_for_an_unknown_reference_is_acknowledged_without_error(): void
    {
        $this->configureGateway();

        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => 'ghost-reference']]);
        $signature = hash_hmac('sha512', $body, 'sk_test_secret');

        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'HTTP_x-paystack-signature' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();
    }

    public function test_a_webhook_only_processes_the_matching_payment_reference(): void
    {
        $this->configureGateway();
        $target = $this->paidOrderWithPayment('target-ref');
        $other = $this->paidOrderWithPayment('other-ref');

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => ['status' => 'success', 'amount' => 15000, 'currency' => 'GHS'],
            ]),
        ]);

        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $target->reference]]);
        $signature = hash_hmac('sha512', $body, 'sk_test_secret');

        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'HTTP_x-paystack-signature' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();

        $this->assertSame(PaymentStatus::Paid, $target->order->fresh()->payment_status);
        $this->assertSame(PaymentStatus::Pending, $other->order->fresh()->payment_status);
    }
}
