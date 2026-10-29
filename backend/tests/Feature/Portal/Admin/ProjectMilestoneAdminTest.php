<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectMilestone;
use Tests\Feature\Portal\PortalTestCase;

class ProjectMilestoneAdminTest extends PortalTestCase
{
    public function test_guests_cannot_create_milestones(): void
    {
        $project = Project::factory()->create();

        $this->post("/portal/admin/website/projects/{$project->slug}/milestones", [
            'title' => 'x',
            'status' => 'upcoming',
        ])->assertRedirect('/login');
    }

    public function test_a_client_cannot_create_a_milestone(): void
    {
        $project = Project::factory()->create(['client_id' => Client::factory()->create()->id]);

        $this->actingAs($this->clientUser())
            ->post("/portal/admin/website/projects/{$project->slug}/milestones", [
                'title' => 'Sneaky milestone',
                'status' => 'upcoming',
            ])
            ->assertForbidden();
    }

    public function test_an_admin_can_create_a_milestone(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/milestones", [
                'title' => 'Discovery',
                'description' => 'Kickoff and requirements gathering.',
                'status' => 'upcoming',
                'client_visible' => true,
                'requires_client_approval' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_milestones', ['project_id' => $project->id, 'title' => 'Discovery']);
    }

    public function test_a_project_manager_can_create_a_milestone(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->projectManager())
            ->post("/portal/admin/website/projects/{$project->slug}/milestones", [
                'title' => 'Planning',
                'status' => 'upcoming',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_milestones', ['title' => 'Planning']);
    }

    public function test_a_developer_cannot_create_a_milestone(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->developer())
            ->post("/portal/admin/website/projects/{$project->slug}/milestones", [
                'title' => 'Should not exist',
                'status' => 'upcoming',
            ])
            ->assertForbidden();
    }

    public function test_an_admin_can_update_a_milestone(): void
    {
        $milestone = ProjectMilestone::factory()->create(['status' => 'upcoming']);

        $this->actingAs($this->admin())
            ->put("/portal/admin/website/projects/{$milestone->project->slug}/milestones/{$milestone->id}", [
                'title' => $milestone->title,
                'status' => 'in_progress',
                'client_visible' => true,
                'requires_client_approval' => false,
            ])
            ->assertRedirect();

        $this->assertSame('in_progress', $milestone->fresh()->status->value);
    }

    public function test_an_admin_can_delete_a_milestone(): void
    {
        $milestone = ProjectMilestone::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/projects/{$milestone->project->slug}/milestones/{$milestone->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('project_milestones', ['id' => $milestone->id]);
    }

    public function test_milestones_can_be_reordered(): void
    {
        $project = Project::factory()->create();
        $first = ProjectMilestone::factory()->for($project)->create(['order' => 0]);
        $second = ProjectMilestone::factory()->for($project)->create(['order' => 1]);

        $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/milestones-reorder", [
                'order' => [$second->id, $first->id],
            ])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }

    public function test_setting_requires_approval_notifies_the_clients_users(): void
    {
        $client = Client::factory()->create();
        $clientUser = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $milestone = ProjectMilestone::factory()->for($project)->create([
            'requires_client_approval' => false,
            'status' => 'in_progress',
        ]);

        $this->actingAs($this->admin())
            ->put("/portal/admin/website/projects/{$project->slug}/milestones/{$milestone->id}", [
                'title' => $milestone->title,
                'status' => 'review',
                'client_visible' => true,
                'requires_client_approval' => true,
            ])
            ->assertRedirect();

        $this->assertSame(1, $clientUser->fresh()->unreadNotifications()->count());
    }
}
