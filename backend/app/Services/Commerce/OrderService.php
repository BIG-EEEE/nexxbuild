<?php

namespace App\Services\Commerce;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Every total in this class is computed from the current Product records
 * behind each cart line, never from anything the browser submitted (M11
 * §29/§30) — the only inputs trusted from a checkout request are which
 * products/quantities are in the cart and the customer's own contact
 * details.
 */
class OrderService
{
    /**
     * @param  list<array{product: Product, quantity: int, subtotal: string}>  $lines
     * @param  array{name: string, email: string, phone?: string|null}  $customer
     */
    public function createPendingOrder(array $lines, array $customer, ?User $user = null): Order
    {
        $subtotal = array_reduce($lines, fn (string $total, array $line) => bcadd($total, $line['subtotal'], 2), '0.00');
        $currency = $lines[0]['product']->currency;

        return DB::transaction(function () use ($lines, $customer, $user, $subtotal, $currency) {
            $order = Order::create([
                'order_number' => Order::generateOrderNumber(),
                'user_id' => $user?->id,
                'client_id' => $user?->client_id,
                'customer_name' => $customer['name'],
                'customer_email' => $customer['email'],
                'customer_phone' => $customer['phone'] ?? null,
                'currency' => $currency,
                'subtotal' => $subtotal,
                'discount_total' => 0,
                'total' => $subtotal,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
            ]);

            foreach ($lines as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'unit_price' => $line['product']->currentPrice(),
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            return $order;
        });
    }

    /**
     * Idempotent on purpose (M11 §19) — a repeated webhook or a verify
     * call that runs twice for the same payment must never double-apply
     * side effects like the OrderPaid event.
     */
    public function markPaid(Order $order, Payment $payment): void
    {
        if ($order->payment_status === PaymentStatus::Paid) {
            return;
        }

        DB::transaction(function () use ($order, $payment) {
            $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);

            $order->update([
                'payment_status' => PaymentStatus::Paid,
                'status' => OrderStatus::Processing,
                'payment_provider' => $payment->provider,
                'payment_reference' => $payment->reference,
            ]);
        });

        OrderPaid::dispatch($order->fresh());
    }

    public function markFailed(Order $order, Payment $payment): void
    {
        if ($order->payment_status === PaymentStatus::Paid) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Failed]);
        $order->update(['payment_status' => PaymentStatus::Failed]);
    }
}
