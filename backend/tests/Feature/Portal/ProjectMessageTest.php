<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectRequest;

class ProjectMessageTest extends PortalTestCase
{
    public function test_a_client_can_post_a_general_message_on_their_own_project(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);

        $this->actingAs($user)
            ->post("/portal/projects/{$project->slug}/messages", ['body' => 'Hello team!'])
            ->assertRedirect();

        $this->assertDatabaseHas('project_messages', [
            'project_id' => $project->id,
            'author_id' => $user->id,
            'body' => 'Hello team!',
        ]);
    }

    public function test_a_client_cannot_post_a_message_on_another_clients_project(): void
    {
        $ownProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $otherProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $user = $this->clientUser($ownProject->client);

        $this->actingAs($user)
            ->post("/portal/projects/{$otherProject->slug}/messages", ['body' => 'Sneaky message'])
            ->assertForbidden();

        $this->assertDatabaseMissing('project_messages', ['body' => 'Sneaky message']);
    }

    public function test_staff_can_post_a_message_on_any_project(): void
    {
        $project = Project::factory()->create(['client_id' => Client::factory()->create()->id]);

        $this->actingAs($this->admin())
            ->post("/portal/projects/{$project->slug}/messages", ['body' => 'Update from the team.'])
            ->assertRedirect();

        $this->assertDatabaseHas('project_messages', ['project_id' => $project->id, 'body' => 'Update from the team.']);
    }

    /**
     * Regression test (M16 security audit): project_request_id was only
     * validated with exists:project_requests,id — a bare existence check
     * with no project scoping — so a user authorized to post on their OWN
     * project could attach the message to a project_request belonging to
     * a DIFFERENT project/client, making it appear in that other client's
     * request thread.
     */
    public function test_a_project_request_id_from_another_project_is_rejected(): void
    {
        $ownClient = Client::factory()->create();
        $ownProject = Project::factory()->create(['client_id' => $ownClient->id]);
        $user = $this->clientUser($ownClient);

        $otherProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $otherRequest = ProjectRequest::factory()->create(['project_id' => $otherProject->id]);

        $this->actingAs($user)
            ->post("/portal/projects/{$ownProject->slug}/messages", [
                'body' => 'Trying to attach to someone else\'s request',
                'project_request_id' => $otherRequest->id,
            ])
            ->assertSessionHasErrors('project_request_id');

        $this->assertDatabaseMissing('project_messages', [
            'body' => 'Trying to attach to someone else\'s request',
        ]);
    }

    public function test_a_project_request_id_belonging_to_the_same_project_is_accepted(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->create(['client_id' => $client->id]);
        $user = $this->clientUser($client);
        $request = ProjectRequest::factory()->create(['project_id' => $project->id]);

        $this->actingAs($user)
            ->post("/portal/projects/{$project->slug}/messages", [
                'body' => 'Re: my request',
                'project_request_id' => $request->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_messages', [
            'project_request_id' => $request->id,
            'body' => 'Re: my request',
        ]);
    }

    public function test_posting_a_message_notifies_the_other_party(): void
    {
        $client = Client::factory()->create();
        $clientUser = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $staff = $this->admin();

        $this->actingAs($clientUser)
            ->post("/portal/projects/{$project->slug}/messages", ['body' => 'Question for the team.'])
            ->assertRedirect();

        $this->assertSame(1, $staff->fresh()->unreadNotifications()->count());
    }
}
