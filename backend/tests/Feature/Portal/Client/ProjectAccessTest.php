<?php

namespace Tests\Feature\Portal\Client;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectMilestone;
use Tests\Feature\Portal\PortalTestCase;

class ProjectAccessTest extends PortalTestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $project = Project::factory()->create();

        $this->get("/portal/projects/{$project->slug}")->assertRedirect('/login');
    }

    public function test_a_client_can_view_their_own_project(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);

        $this->actingAs($user)
            ->get("/portal/projects/{$project->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Client/Projects/Show')
                ->where('project.id', $project->id));
    }

    public function test_a_client_cannot_view_another_clients_project_by_changing_the_url(): void
    {
        $ownProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $otherProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $user = $this->clientUser($ownProject->client);

        $this->actingAs($user)
            ->get("/portal/projects/{$otherProject->slug}")
            ->assertForbidden();
    }

    public function test_a_client_with_no_client_id_is_forbidden_from_any_project(): void
    {
        $project = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $user = $this->clientUser();
        $user->update(['client_id' => null]);

        $this->actingAs($user->fresh())
            ->get("/portal/projects/{$project->slug}")
            ->assertForbidden();
    }

    public function test_index_only_lists_the_clients_own_projects(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $ownProject = Project::factory()->create(['client_id' => $client->id, 'name' => 'Mine']);
        Project::factory()->create(['client_id' => Client::factory()->create()->id, 'name' => 'Not mine']);

        $this->actingAs($user)
            ->get('/portal/projects')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Client/Projects/Index')
                ->has('projects', 1)
                ->where('projects.0.id', $ownProject->id));
    }

    public function test_a_staff_member_hitting_client_project_routes_is_forbidden(): void
    {
        $project = Project::factory()->create(['client_id' => Client::factory()->create()->id]);

        $this->actingAs($this->admin())
            ->get("/portal/projects/{$project->slug}")
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get('/portal/projects')
            ->assertForbidden();
    }

    public function test_client_project_view_only_exposes_the_allow_listed_fields(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create([
            'client_id' => $client->id,
            'budget' => 50000,
            'internal_notes' => 'Sensitive internal note',
            'strategy' => 'Internal strategy detail',
        ]);

        $response = $this->actingAs($user)->get("/portal/projects/{$project->slug}");

        $response->assertOk();
        $response->assertDontSee('Sensitive internal note');
        $response->assertDontSee('Internal strategy detail');
        $response->assertDontSee('50000');
    }

    public function test_hidden_milestones_are_not_shown_to_the_client(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        ProjectMilestone::factory()->for($project)->create(['title' => 'Visible', 'client_visible' => true]);
        ProjectMilestone::factory()->for($project)->hidden()->create(['title' => 'Internal only']);

        $response = $this->actingAs($user)->get("/portal/projects/{$project->slug}");

        $response->assertOk();
        $response->assertSee('Visible');
        $response->assertDontSee('Internal only');
    }
}
