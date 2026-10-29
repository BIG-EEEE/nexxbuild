<?php

namespace Database\Factories;

use App\Models\Form;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Form>
 */
class FormFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->words(3, true);

        return [
            'name' => ucfirst($name),
            'slug' => (string) str($name)->slug(),
            'description' => $this->faker->sentence(12),
            'is_multistep' => false,
            'status' => 'active',
            'success_message' => 'Thank you — your submission was received.',
            'redirect_url' => null,
            'notify_admin' => true,
            'admin_recipient_emails' => null,
            'send_confirmation' => false,
            'confirmation_subject' => null,
            'confirmation_message' => null,
            'recaptcha_enabled' => false,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function multistep(): static
    {
        return $this->state(['is_multistep' => true]);
    }
}
