<?php

namespace Database\Factories;

use App\Enums\FileCategory;
use App\Models\Project;
use App\Models\ProjectFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectFile>
 */
class ProjectFileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'uploaded_by' => User::factory(),
            'disk' => 'local',
            'path' => 'project-files/'.$this->faker->uuid().'.pdf',
            'original_filename' => $this->faker->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => $this->faker->numberBetween(1000, 500000),
            'category' => FileCategory::Documents->value,
            'client_visible' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(['client_visible' => false]);
    }
}
