<?php

namespace Tests\Feature\Portal\Client;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectMilestone;
use Tests\Feature\Portal\PortalTestCase;

class MilestoneApprovalTest extends PortalTestCase
{
    public function test_a_client_can_approve_a_milestone_that_requires_it(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $milestone = ProjectMilestone::factory()->for($project)->requiresApproval()->create();

        $this->actingAs($user)
            ->post("/portal/milestones/{$milestone->id}/approval", ['action' => 'approved'])
            ->assertRedirect();

        $this->assertSame('approved', $milestone->fresh()->status->value);
        $this->assertDatabaseHas('milestone_approvals', [
            'project_milestone_id' => $milestone->id,
            'user_id' => $user->id,
            'action' => 'approved',
        ]);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'milestone_approved',
        ]);
    }

    public function test_a_client_can_request_changes_with_a_comment(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $milestone = ProjectMilestone::factory()->for($project)->requiresApproval()->create();

        $this->actingAs($user)
            ->post("/portal/milestones/{$milestone->id}/approval", [
                'action' => 'changes_requested',
                'comment' => 'Please adjust the header spacing.',
            ])
            ->assertRedirect();

        $this->assertSame('in_progress', $milestone->fresh()->status->value);
        $this->assertDatabaseHas('milestone_approvals', [
            'project_milestone_id' => $milestone->id,
            'action' => 'changes_requested',
            'comment' => 'Please adjust the header spacing.',
        ]);
    }

    public function test_requesting_changes_without_a_comment_is_rejected(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $milestone = ProjectMilestone::factory()->for($project)->requiresApproval()->create();

        $this->actingAs($user)
            ->post("/portal/milestones/{$milestone->id}/approval", ['action' => 'changes_requested'])
            ->assertSessionHasErrors('comment');
    }

    public function test_a_client_cannot_act_on_a_milestone_that_does_not_require_approval(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $milestone = ProjectMilestone::factory()->for($project)->create([
            'requires_client_approval' => false,
            'status' => 'review',
        ]);

        $this->actingAs($user)
            ->post("/portal/milestones/{$milestone->id}/approval", ['action' => 'approved'])
            ->assertForbidden();
    }

    public function test_a_client_cannot_approve_another_clients_milestone(): void
    {
        $ownProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $otherProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $user = $this->clientUser($ownProject->client);
        $milestone = ProjectMilestone::factory()->for($otherProject)->requiresApproval()->create();

        $this->actingAs($user)
            ->post("/portal/milestones/{$milestone->id}/approval", ['action' => 'approved'])
            ->assertForbidden();

        $this->assertSame('review', $milestone->fresh()->status->value);
        $this->assertDatabaseCount('milestone_approvals', 0);
    }

    public function test_a_hidden_milestone_cannot_be_approved_by_the_client(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $milestone = ProjectMilestone::factory()->for($project)->hidden()->create([
            'requires_client_approval' => true,
            'status' => 'review',
        ]);

        $this->actingAs($user)
            ->post("/portal/milestones/{$milestone->id}/approval", ['action' => 'approved'])
            ->assertForbidden();
    }

    public function test_staff_cannot_use_the_client_approval_endpoint(): void
    {
        $project = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $milestone = ProjectMilestone::factory()->for($project)->requiresApproval()->create();

        $this->actingAs($this->admin())
            ->post("/portal/milestones/{$milestone->id}/approval", ['action' => 'approved'])
            ->assertForbidden();
    }
}
