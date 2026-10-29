<?php

namespace Tests\Feature\Portal;

use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectMilestone;
use App\Models\ProjectRequest;

/**
 * "What is assigned to me?" (M9 §6) — scoped entirely to the signed-in
 * staff member's own project team membership.
 */
class MyWorkTest extends PortalTestCase
{
    public function test_a_developer_sees_only_their_assigned_projects(): void
    {
        $developer = $this->developer();
        $ownProject = Project::factory()->create(['name' => 'Mine']);
        $otherProject = Project::factory()->create(['name' => 'Not mine']);
        ProjectAssignment::factory()->for($ownProject)->for($developer, 'user')->create();
        ProjectAssignment::factory()->for($otherProject)->create();

        $response = $this->actingAs($developer)->get('/portal/my-work');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Portal/MyWork')
            ->has('projects', 1)
            ->where('projects.0.name', 'Mine'));
    }

    public function test_milestones_and_requests_from_unassigned_projects_never_appear(): void
    {
        $developer = $this->developer();
        $ownProject = Project::factory()->create();
        $otherProject = Project::factory()->create();
        ProjectAssignment::factory()->for($ownProject)->for($developer, 'user')->create();

        ProjectMilestone::factory()->for($ownProject)->create(['title' => 'Visible', 'status' => 'in_progress']);
        ProjectMilestone::factory()->for($otherProject)->create(['title' => 'Hidden', 'status' => 'in_progress']);
        ProjectRequest::factory()->for($ownProject)->create(['title' => 'Visible request', 'status' => 'open']);
        ProjectRequest::factory()->for($otherProject)->create(['title' => 'Hidden request', 'status' => 'open']);

        $response = $this->actingAs($developer)->get('/portal/my-work');

        $response->assertInertia(fn ($page) => $page
            ->has('activeMilestones', 1)
            ->where('activeMilestones.0.title', 'Visible')
            ->has('requests', 1)
            ->where('requests.0.title', 'Visible request'));
    }

    public function test_an_empty_roster_shows_an_honest_empty_state(): void
    {
        $response = $this->actingAs($this->developer())->get('/portal/my-work');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->has('projects', 0));
    }

    public function test_a_client_cannot_access_my_work(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/my-work')
            ->assertForbidden();
    }

    public function test_a_project_manager_sees_their_own_assignments_too(): void
    {
        $pm = $this->projectManager();
        $project = Project::factory()->create();
        ProjectAssignment::factory()->for($project)->for($pm, 'user')->manager()->create();

        $response = $this->actingAs($pm)->get('/portal/my-work');

        $response->assertInertia(fn ($page) => $page->has('projects', 1));
    }
}
