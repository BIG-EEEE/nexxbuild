<?php

namespace Database\Factories;

use App\Enums\ProjectAssignmentRole;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectAssignment>
 */
class ProjectAssignmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'user_id' => User::factory(),
            'role' => ProjectAssignmentRole::Developer->value,
            'assigned_by' => null,
        ];
    }

    public function manager(): static
    {
        return $this->state(['role' => ProjectAssignmentRole::Manager->value]);
    }
}
