<?php

namespace Tests\Feature\Commerce;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Commerce\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<array{product: Product, quantity: int, subtotal: string}>
     */
    private function lines(Product $product, int $quantity = 1): array
    {
        return [[
            'product' => $product,
            'quantity' => $quantity,
            'subtotal' => bcmul($product->currentPrice(), (string) $quantity, 2),
        ]];
    }

    public function test_it_computes_the_subtotal_from_the_live_product_price(): void
    {
        $product = Product::factory()->create(['price' => '75.50', 'sale_price' => null]);

        $order = app(OrderService::class)->createPendingOrder($this->lines($product, 2), [
            'name' => 'Ama Boateng', 'email' => 'ama@example.com',
        ]);

        $this->assertSame('151.00', $order->total);
        $this->assertSame('151.00', $order->subtotal);
    }

    public function test_it_uses_the_sale_price_when_present(): void
    {
        $product = Product::factory()->create(['price' => '100.00', 'sale_price' => '70.00']);

        $order = app(OrderService::class)->createPendingOrder($this->lines($product, 1), [
            'name' => 'Ama Boateng', 'email' => 'ama@example.com',
        ]);

        $this->assertSame('70.00', $order->total);
    }

    public function test_it_snapshots_the_product_name_and_price_onto_the_order_item(): void
    {
        $product = Product::factory()->create(['name' => 'KMD Docs Pro', 'price' => '50.00']);

        $order = app(OrderService::class)->createPendingOrder($this->lines($product, 1), [
            'name' => 'Ama Boateng', 'email' => 'ama@example.com',
        ]);

        $item = $order->items->first();
        $this->assertSame('KMD Docs Pro', $item->product_name);
        $this->assertSame('50.00', $item->unit_price);

        // The snapshot must survive a later rename of the live product.
        $product->update(['name' => 'KMD Docs Pro v2', 'price' => '999.00']);
        $this->assertSame('KMD Docs Pro', $item->fresh()->product_name);
        $this->assertSame('50.00', $item->fresh()->unit_price);
    }

    public function test_it_creates_one_order_item_per_cart_line(): void
    {
        $a = Product::factory()->create(['price' => '20.00']);
        $b = Product::factory()->create(['price' => '30.00']);

        $order = app(OrderService::class)->createPendingOrder(
            [...$this->lines($a, 1), ...$this->lines($b, 2)],
            ['name' => 'Ama Boateng', 'email' => 'ama@example.com'],
        );

        $this->assertCount(2, $order->items);
        $this->assertSame('80.00', $order->total);
    }

    public function test_order_numbers_are_unique(): void
    {
        $product = Product::factory()->create();
        $numbers = [];

        for ($i = 0; $i < 5; $i++) {
            $order = app(OrderService::class)->createPendingOrder($this->lines($product, 1), [
                'name' => 'Ama Boateng', 'email' => 'ama@example.com',
            ]);
            $numbers[] = $order->order_number;
        }

        $this->assertSame($numbers, array_unique($numbers));
    }

    public function test_mark_paid_is_idempotent(): void
    {
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Pending, 'status' => OrderStatus::Pending]);
        $payment = Payment::factory()->create(['order_id' => $order->id, 'status' => PaymentStatus::Pending]);

        $service = app(OrderService::class);
        $service->markPaid($order, $payment);
        $paidAt = $payment->fresh()->paid_at;

        // Calling it again must not throw, re-dispatch side effects, or move paid_at.
        $service->markPaid($order->fresh(), $payment->fresh());

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertEquals($paidAt, $payment->fresh()->paid_at);
    }

    public function test_mark_failed_does_not_downgrade_an_already_paid_order(): void
    {
        $order = Order::factory()->create(['payment_status' => PaymentStatus::Paid, 'status' => OrderStatus::Processing]);
        $payment = Payment::factory()->create(['order_id' => $order->id, 'status' => PaymentStatus::Paid]);

        app(OrderService::class)->markFailed($order, $payment);

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_a_guest_order_has_no_user_or_client(): void
    {
        $product = Product::factory()->create();

        $order = app(OrderService::class)->createPendingOrder($this->lines($product, 1), [
            'name' => 'Guest Buyer', 'email' => 'guest@example.com',
        ]);

        $this->assertNull($order->user_id);
        $this->assertNull($order->client_id);
        $this->assertFalse($order->ownedBy(User::factory()->create()));
    }

    public function test_order_ownership_matches_by_user_or_by_shared_client(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->forClient($client)->create();

        $order = Order::factory()->create(['user_id' => null, 'client_id' => $client->id]);

        $this->assertTrue($order->ownedBy($user));
        $this->assertFalse($order->ownedBy(User::factory()->create()));
        $this->assertFalse($order->ownedBy(null));
    }
}
