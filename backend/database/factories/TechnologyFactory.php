<?php

namespace Database\Factories;

use App\Models\Technology;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Technology>
 */
class TechnologyFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->word();

        return [
            'slug' => (string) str($name)->slug(),
            'name' => $name,
            'icon' => null,
            'category' => $this->faker->randomElement(['Build', 'Design', 'Commerce', 'Growth']),
        ];
    }
}
