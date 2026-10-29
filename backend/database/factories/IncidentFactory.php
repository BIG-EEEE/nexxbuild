<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class IncidentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'status' => 'investigating',
            'description' => fake()->paragraph(),
            'is_public' => true,
            'started_at' => now()->subHours(2),
            'resolved_at' => null,
            'created_by' => null,
        ];
    }
}
