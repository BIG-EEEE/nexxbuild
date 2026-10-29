<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = $this->faker->randomElement([49, 99, 149, 299]);

        return [
            'order_number' => Order::generateOrderNumber(),
            'user_id' => null,
            'client_id' => null,
            'customer_name' => $this->faker->name(),
            'customer_email' => $this->faker->unique()->safeEmail(),
            'customer_phone' => null,
            'currency' => 'GHS',
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'total' => $subtotal,
            'status' => OrderStatus::Pending->value,
            'payment_status' => PaymentStatus::Pending->value,
            'payment_provider' => null,
            'payment_reference' => null,
            'notes' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state([
            'status' => OrderStatus::Processing->value,
            'payment_status' => PaymentStatus::Paid->value,
        ]);
    }
}
