<?php

namespace Database\Factories;

use App\Models\PricingFeature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PricingFeature>
 */
class PricingFeatureFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->words(3, true),
            'description' => $this->faker->sentence(),
            'icon' => 'CheckCircle2',
            'group' => null,
            'order' => 0,
        ];
    }
}
