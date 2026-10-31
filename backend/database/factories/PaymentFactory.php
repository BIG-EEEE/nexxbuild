<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'provider' => 'paystack',
            'reference' => strtoupper($this->faker->unique()->bothify('PSK-########')),
            'amount' => 99,
            'currency' => 'GHS',
            'status' => PaymentStatus::Pending->value,
            'provider_payload' => null,
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(['status' => PaymentStatus::Paid->value, 'paid_at' => now()]);
    }
}
