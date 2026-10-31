<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->company();

        return [
            'slug' => (string) str($name)->slug(),
            'name' => $name,
            'client_id' => null,
            'status' => 'completed',
            'start_date' => null,
            'end_date' => null,
            'budget' => null,
            'internal_notes' => null,
            'is_public' => false,
            'summary' => $this->faker->sentence(12),
            'overview' => $this->faker->paragraph(),
            'challenge' => $this->faker->paragraph(),
            'strategy' => $this->faker->paragraph(),
            'results' => $this->faker->paragraph(),
            'featured_image' => null,
            'external_url' => null,
            'role' => null,
            'is_featured' => false,
            'published_at' => null,
            'order' => 0,
        ];
    }

    public function published(): static
    {
        return $this->state([
            'is_public' => true,
            'published_at' => now()->subDay(),
        ]);
    }

    public function unpublished(): static
    {
        return $this->state([
            'is_public' => false,
            'published_at' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state([
            'is_public' => true,
            'published_at' => now()->addWeek(),
        ]);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }
}
