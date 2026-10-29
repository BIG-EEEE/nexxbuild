<?php

namespace Tests\Feature\Commerce;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Services\Commerce\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderConfirmationEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_marking_an_order_paid_sends_a_confirmation_email_to_the_customer(): void
    {
        Mail::fake();

        $order = Order::factory()->create([
            'customer_email' => 'ama@example.com',
            'payment_status' => PaymentStatus::Pending,
            'status' => OrderStatus::Pending,
        ]);
        OrderItem::factory()->create(['order_id' => $order->id]);
        $payment = Payment::factory()->create(['order_id' => $order->id, 'status' => PaymentStatus::Pending]);

        app(OrderService::class)->markPaid($order, $payment);

        Mail::assertQueued(OrderConfirmationMail::class, fn ($mail) => $mail->hasTo('ama@example.com')
            && $mail->order->id === $order->id);
    }

    public function test_a_failed_payment_does_not_send_a_confirmation_email(): void
    {
        Mail::fake();

        $order = Order::factory()->create(['payment_status' => PaymentStatus::Pending, 'status' => OrderStatus::Pending]);
        $payment = Payment::factory()->create(['order_id' => $order->id, 'status' => PaymentStatus::Pending]);

        app(OrderService::class)->markFailed($order, $payment);

        Mail::assertNothingSent();
    }

    public function test_the_confirmation_email_renders_the_order_total_and_a_receipt_link(): void
    {
        $order = Order::factory()->create(['total' => '150.00', 'currency' => 'GHS']);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_name' => 'QA Test Product', 'subtotal' => '150.00']);

        $rendered = (new OrderConfirmationMail($order->load('items')))->render();

        $this->assertStringContainsString('QA Test Product', $rendered);
        $this->assertStringContainsString('150.00', $rendered);
        $this->assertStringContainsString('/receipt/'.$order->order_number, $rendered);
    }
}
