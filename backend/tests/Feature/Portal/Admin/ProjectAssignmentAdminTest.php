<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Notifications\ProjectAssignedNotification;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Portal\PortalTestCase;

class ProjectAssignmentAdminTest extends PortalTestCase
{
    public function test_an_admin_can_assign_a_developer_to_a_project(): void
    {
        Notification::fake();

        $project = Project::factory()->create();
        $developer = $this->developer();

        $response = $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/assignments", [
                'user_id' => $developer->id,
                'role' => 'developer',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('project_assignments', [
            'project_id' => $project->id,
            'user_id' => $developer->id,
            'role' => 'developer',
        ]);
        Notification::assertSentTo($developer, ProjectAssignedNotification::class);
    }

    public function test_a_project_manager_can_assign_staff(): void
    {
        $project = Project::factory()->create();
        $developer = $this->developer();

        $this->actingAs($this->projectManager())
            ->post("/portal/admin/website/projects/{$project->slug}/assignments", [
                'user_id' => $developer->id,
                'role' => 'developer',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_assignments', ['project_id' => $project->id, 'user_id' => $developer->id]);
    }

    public function test_a_developer_cannot_assign_staff(): void
    {
        $project = Project::factory()->create();
        $other = $this->developer();

        $this->actingAs($this->developer())
            ->post("/portal/admin/website/projects/{$project->slug}/assignments", [
                'user_id' => $other->id,
                'role' => 'developer',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('project_assignments', 0);
    }

    public function test_a_client_cannot_assign_staff(): void
    {
        $project = Project::factory()->create();
        $developer = $this->developer();

        $this->actingAs($this->clientUser())
            ->post("/portal/admin/website/projects/{$project->slug}/assignments", [
                'user_id' => $developer->id,
                'role' => 'developer',
            ])
            ->assertForbidden();
    }

    public function test_a_client_cannot_be_assigned_to_a_project(): void
    {
        $project = Project::factory()->create();
        $client = $this->clientUser();

        $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/assignments", [
                'user_id' => $client->id,
                'role' => 'developer',
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('project_assignments', 0);
    }

    public function test_a_staff_member_cannot_be_assigned_to_the_same_project_twice(): void
    {
        $project = Project::factory()->create();
        $developer = $this->developer();
        ProjectAssignment::factory()->for($project)->for($developer, 'user')->create();

        $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/assignments", [
                'user_id' => $developer->id,
                'role' => 'manager',
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('project_assignments', 1);
    }

    public function test_an_admin_can_remove_a_team_member(): void
    {
        $project = Project::factory()->create();
        $assignment = ProjectAssignment::factory()->for($project)->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/projects/{$project->slug}/assignments/{$assignment->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('project_assignments', ['id' => $assignment->id]);
    }

    public function test_a_developer_cannot_remove_a_team_member(): void
    {
        $project = Project::factory()->create();
        $assignment = ProjectAssignment::factory()->for($project)->create();

        $this->actingAs($this->developer())
            ->delete("/portal/admin/website/projects/{$project->slug}/assignments/{$assignment->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('project_assignments', ['id' => $assignment->id]);
    }

    public function test_an_assignment_cannot_be_removed_through_the_wrong_project(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $assignment = ProjectAssignment::factory()->for($projectA)->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/projects/{$projectB->slug}/assignments/{$assignment->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('project_assignments', ['id' => $assignment->id]);
    }

    public function test_assigning_records_project_activity(): void
    {
        $project = Project::factory()->create();
        $developer = $this->developer();

        $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/assignments", [
                'user_id' => $developer->id,
                'role' => 'developer',
            ]);

        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'staff_assigned',
        ]);
    }
}
