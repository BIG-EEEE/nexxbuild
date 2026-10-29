<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StatusServiceFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Core Application', 'Database', 'Storage', 'Cache', 'Queue',
            'Scheduled Tasks', 'Email', 'Search', 'Authentication',
        ]).' '.fake()->unique()->numberBetween(1, 100000);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'internal_key' => null,
            'is_public' => true,
            'sort_order' => 0,
            'monitoring_started_on' => now()->subDays(30),
        ];
    }
}
