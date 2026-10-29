<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectMedia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectMedia>
 */
class ProjectMediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'path' => '/images/projects/placeholder.jpg',
            'type' => 'screenshot',
            'alt_text' => $this->faker->sentence(4),
            'caption' => null,
            'order' => 0,
        ];
    }
}
