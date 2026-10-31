<?php

namespace Database\Factories;

use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailLog>
 */
class EmailLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'template_key' => 'test_email',
            'recipient_email' => $this->faker->unique()->safeEmail(),
            'recipient_name' => $this->faker->name(),
            'subject' => $this->faker->sentence(4),
            'status' => 'sent',
            'sent_at' => now(),
        ];
    }

    public function failed(): static
    {
        return $this->state([
            'status' => 'failed',
            'error_message' => 'Connection could not be established with host.',
            'sent_at' => null,
        ]);
    }
}
