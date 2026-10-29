<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectRequest;
use Tests\Feature\Portal\PortalTestCase;

class ProjectRequestAdminTest extends PortalTestCase
{
    public function test_guests_cannot_view_the_requests_inbox(): void
    {
        $this->get('/portal/admin/requests')->assertRedirect('/login');
    }

    public function test_a_client_cannot_view_the_admin_requests_inbox(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/requests')
            ->assertForbidden();
    }

    public function test_a_developer_cannot_view_the_admin_requests_inbox(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/requests')
            ->assertForbidden();
    }

    public function test_an_admin_sees_requests_across_every_project(): void
    {
        ProjectRequest::factory()->count(3)->create();

        $this->actingAs($this->admin())
            ->get('/portal/admin/requests')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Requests/Index')->has('requests', 3));
    }

    public function test_an_admin_can_triage_a_request(): void
    {
        $staff = $this->admin();
        $request = ProjectRequest::factory()->create(['status' => 'open', 'priority' => 'normal']);

        $this->actingAs($this->admin())
            ->put("/portal/admin/requests/{$request->id}", [
                'status' => 'in_progress',
                'priority' => 'high',
                'assigned_to' => $staff->id,
            ])
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('in_progress', $request->status->value);
        $this->assertSame('high', $request->priority->value);
        $this->assertSame($staff->id, $request->assigned_to);
    }

    public function test_changing_status_notifies_the_requester(): void
    {
        $client = Client::factory()->create();
        $requester = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $request = ProjectRequest::factory()->for($project)->create([
            'requested_by' => $requester->id,
            'status' => 'open',
        ]);

        $this->actingAs($this->admin())
            ->put("/portal/admin/requests/{$request->id}", [
                'status' => 'resolved',
                'priority' => $request->priority->value,
            ])
            ->assertRedirect();

        $this->assertSame(1, $requester->fresh()->unreadNotifications()->count());
    }
}
