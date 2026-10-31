<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectSection>
 */
class ProjectSectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'type' => 'custom',
            'content' => ['heading' => $this->faker->sentence(4), 'body' => $this->faker->paragraph()],
            'order' => 0,
        ];
    }
}
