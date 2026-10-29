<?php

namespace Tests\Feature\Portal\Client;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectRequest;
use Tests\Feature\Portal\PortalTestCase;

class RequestTest extends PortalTestCase
{
    public function test_a_client_can_submit_a_request_on_their_own_project(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);

        $this->actingAs($user)
            ->post("/portal/projects/{$project->slug}/requests", [
                'title' => 'Need the brand colors',
                'description' => 'Could you share the hex codes?',
                'category' => 'content',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_requests', [
            'project_id' => $project->id,
            'requested_by' => $user->id,
            'title' => 'Need the brand colors',
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'request_submitted',
        ]);
    }

    public function test_a_client_cannot_submit_a_request_on_another_clients_project(): void
    {
        $ownProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $otherProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $user = $this->clientUser($ownProject->client);

        $this->actingAs($user)
            ->post("/portal/projects/{$otherProject->slug}/requests", [
                'title' => 'Sneaky request',
                'description' => 'Should not be allowed',
                'category' => 'general',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('project_requests', ['title' => 'Sneaky request']);
    }

    public function test_a_client_can_view_their_own_request(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $request = ProjectRequest::factory()->for($project)->create();

        $this->actingAs($user)
            ->get("/portal/requests/{$request->id}")
            ->assertOk();
    }

    public function test_a_client_cannot_view_another_clients_request(): void
    {
        $ownProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $otherProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $user = $this->clientUser($ownProject->client);
        $request = ProjectRequest::factory()->for($otherProject)->create();

        $this->actingAs($user)
            ->get("/portal/requests/{$request->id}")
            ->assertForbidden();
    }

    public function test_index_only_lists_requests_belonging_to_the_clients_own_projects(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $ownProject = Project::factory()->create(['client_id' => $client->id]);
        $otherProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $ownRequest = ProjectRequest::factory()->for($ownProject)->create();
        ProjectRequest::factory()->for($otherProject)->create();

        $this->actingAs($user)
            ->get('/portal/requests')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Client/Requests/Index')
                ->has('requests', 1)
                ->where('requests.0.id', $ownRequest->id));
    }

    public function test_a_client_can_reply_to_their_own_request_thread(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $request = ProjectRequest::factory()->for($project)->create();

        $this->actingAs($user)
            ->post("/portal/projects/{$project->slug}/messages", [
                'body' => 'Following up on this.',
                'project_request_id' => $request->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_messages', [
            'project_id' => $project->id,
            'project_request_id' => $request->id,
            'author_id' => $user->id,
            'body' => 'Following up on this.',
        ]);
    }
}
