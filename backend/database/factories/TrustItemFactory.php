<?php

namespace Database\Factories;

use App\Models\TrustItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TrustItem>
 */
class TrustItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'icon' => 'Package',
            'name' => $this->faker->unique()->sentence(3),
            'description' => $this->faker->sentence(10),
            'is_active' => true,
            'order' => 0,
        ];
    }
}
