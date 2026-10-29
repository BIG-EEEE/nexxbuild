<?php

namespace Database\Factories;

use App\Enums\RequestCategory;
use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use App\Models\Project;
use App\Models\ProjectRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectRequest>
 */
class ProjectRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'requested_by' => User::factory(),
            'assigned_to' => null,
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'category' => RequestCategory::General->value,
            'status' => RequestStatus::Open->value,
            'priority' => RequestPriority::Normal->value,
        ];
    }
}
