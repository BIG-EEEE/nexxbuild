<?php

namespace Database\Factories;

use App\Enums\MilestoneStatus;
use App\Models\Project;
use App\Models\ProjectMilestone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectMilestone>
 */
class ProjectMilestoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->sentence(12),
            'status' => MilestoneStatus::Upcoming->value,
            'order' => 0,
            'due_date' => null,
            'completed_date' => null,
            'client_visible' => true,
            'requires_client_approval' => false,
        ];
    }

    public function requiresApproval(): static
    {
        return $this->state(['requires_client_approval' => true, 'status' => MilestoneStatus::Review->value]);
    }

    public function complete(): static
    {
        return $this->state([
            'status' => MilestoneStatus::Complete->value,
            'completed_date' => now()->subDay(),
        ]);
    }

    public function hidden(): static
    {
        return $this->state(['client_visible' => false]);
    }
}
