<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->words(3, true);

        return [
            'slug' => (string) str($name)->slug(),
            'name' => ucfirst($name),
            'tagline' => $this->faker->sentence(4),
            'short_description' => $this->faker->sentence(10),
            'description' => $this->faker->paragraph(),
            'problem' => $this->faker->paragraph(),
            'outcomes' => [$this->faker->sentence(4), $this->faker->sentence(4)],
            'icon' => null,
            'featured_image' => null,
            'status' => 'published',
            'is_featured' => false,
            'order' => 0,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => 'draft']);
    }

    public function archived(): static
    {
        return $this->state(['status' => 'archived']);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }
}
