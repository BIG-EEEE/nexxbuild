<?php

namespace Database\Factories;

use App\Enums\InquiryStatus;
use App\Models\Client;
use App\Models\ContactSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactSubmission>
 */
class ContactSubmissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'company' => $this->faker->company(),
            'service' => null,
            'message' => $this->faker->paragraph(),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => 'phpunit',
        ];
    }

    public function status(InquiryStatus $status): static
    {
        return $this->state(['status' => $status->value]);
    }

    public function converted(): static
    {
        return $this->state(fn () => [
            'status' => InquiryStatus::Won->value,
            'handled_at' => now(),
            'converted_client_id' => Client::factory(),
        ]);
    }
}
