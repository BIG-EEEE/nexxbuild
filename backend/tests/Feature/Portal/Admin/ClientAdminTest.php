<?php

namespace Tests\Feature\Portal\Admin;

use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectAssignment;
use App\Models\ProjectRequest;
use App\Notifications\ClientInvitedNotification;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Portal\PortalTestCase;

class ClientAdminTest extends PortalTestCase
{
    public function test_guests_cannot_access_the_clients_list(): void
    {
        $this->get('/portal/admin/clients')->assertRedirect('/login');
    }

    public function test_a_client_role_cannot_access_the_admin_clients_list(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/clients')
            ->assertForbidden();
    }

    public function test_a_developer_without_view_clients_permission_is_forbidden(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/clients')
            ->assertForbidden();
    }

    public function test_an_admin_can_view_the_clients_list(): void
    {
        Client::factory()->count(2)->create();

        $this->actingAs($this->admin())
            ->get('/portal/admin/clients')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Clients/Index')->has('clients', 2));
    }

    public function test_an_admin_can_create_a_client(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/clients', ['name' => 'Acme Co', 'email' => 'hi@acme.test'])
            ->assertRedirect();

        $this->assertDatabaseHas('clients', ['name' => 'Acme Co', 'email' => 'hi@acme.test']);
    }

    public function test_an_admin_can_update_a_client(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($this->admin())
            ->put("/portal/admin/clients/{$client->id}", ['name' => 'Renamed Co'])
            ->assertRedirect();

        $this->assertSame('Renamed Co', $client->fresh()->name);
    }

    public function test_an_admin_can_invite_a_user_to_a_client(): void
    {
        Notification::fake();
        $client = Client::factory()->create();

        $this->actingAs($this->admin())
            ->post("/portal/admin/clients/{$client->id}/invite", ['email' => 'newclient@example.com'])
            ->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'email' => 'newclient@example.com',
            'client_id' => $client->id,
            'role' => 'Client',
        ]);
        Notification::assertSentOnDemand(ClientInvitedNotification::class);
    }

    public function test_inviting_an_email_that_already_has_an_account_fails(): void
    {
        $client = Client::factory()->create();
        $existing = $this->clientUser();

        $this->actingAs($this->admin())
            ->post("/portal/admin/clients/{$client->id}/invite", ['email' => $existing->email])
            ->assertSessionHasErrors('email');
    }

    public function test_the_client_show_page_surfaces_operational_data(): void
    {
        $client = Client::factory()->create();
        $project = Project::factory()->for($client)->create();
        $assignment = ProjectAssignment::factory()->for($project)->create();
        $request = ProjectRequest::factory()->for($project)->create(['status' => 'open']);
        ProjectActivity::record($project, ProjectActivity::PROJECT_CREATED, 'Project created.');
        $inquiry = ContactSubmission::factory()->create(['converted_client_id' => $client->id]);

        $response = $this->actingAs($this->admin())->get("/portal/admin/clients/{$client->id}");

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Portal/Admin/Clients/Show')
            ->has('outstandingRequests', 1)
            ->where('outstandingRequests.0.id', $request->id)
            ->has('recentActivity', 1)
            ->has('inquiries', 1)
            ->where('inquiries.0.id', $inquiry->id)
            ->has('projects.0.assignments', 1)
            ->where('projects.0.assignments.0.id', $assignment->id));
    }

    public function test_another_clients_requests_never_appear_on_this_clients_page(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $projectB = Project::factory()->for($clientB)->create();
        ProjectRequest::factory()->for($projectB)->create(['status' => 'open']);

        $response = $this->actingAs($this->admin())->get("/portal/admin/clients/{$clientA->id}");

        $response->assertInertia(fn ($page) => $page->has('outstandingRequests', 0));
    }

    public function test_client_show_page_summarizes_commerce_history_grouped_by_currency(): void
    {
        $client = Client::factory()->create();
        Order::factory()->for($client)->create(['payment_status' => PaymentStatus::Paid, 'currency' => 'GHS', 'total' => '100.00']);
        Order::factory()->for($client)->create(['payment_status' => PaymentStatus::Paid, 'currency' => 'GHS', 'total' => '50.00']);
        Order::factory()->for($client)->create(['payment_status' => PaymentStatus::Pending, 'currency' => 'GHS', 'total' => '20.00']);

        $response = $this->actingAs($this->admin())->get("/portal/admin/clients/{$client->id}");

        $response->assertInertia(fn ($page) => $page
            ->where('commerceSummary.total_orders', 3)
            ->where('commerceSummary.paid_orders', 2)
            ->where('commerceSummary.pending_orders', 1)
            ->where('commerceSummary.spend_by_currency.GHS', 150));
    }

    public function test_another_clients_orders_never_appear_on_this_clients_page(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        Order::factory()->for($clientB)->create();

        $response = $this->actingAs($this->admin())->get("/portal/admin/clients/{$clientA->id}");

        $response->assertInertia(fn ($page) => $page->has('orders', 0));
    }

    public function test_client_show_page_lists_email_communication_history(): void
    {
        $client = Client::factory()->create();
        EmailLog::factory()->for($client)->create(['subject' => 'Order confirmed']);
        EmailLog::factory()->failed()->for($client)->create(['subject' => 'Welcome email']);

        $response = $this->actingAs($this->admin())->get("/portal/admin/clients/{$client->id}");

        $response->assertInertia(fn ($page) => $page->has('emailLog', 2));
    }

    public function test_another_clients_emails_never_appear_on_this_clients_page(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        EmailLog::factory()->for($clientB)->create();

        $response = $this->actingAs($this->admin())->get("/portal/admin/clients/{$clientA->id}");

        $response->assertInertia(fn ($page) => $page->has('emailLog', 0));
    }

    public function test_client_timeline_merges_events_across_domains_in_chronological_order(): void
    {
        $client = Client::factory()->create(['created_at' => now()->subDays(5)]);
        Order::factory()->for($client)->create(['payment_status' => PaymentStatus::Paid, 'created_at' => now()->subDays(2)]);
        EmailLog::factory()->for($client)->create(['created_at' => now()->subDay()]);

        $response = $this->actingAs($this->admin())->get("/portal/admin/clients/{$client->id}");

        $response->assertInertia(fn ($page) => $page->where('timeline', function ($timeline) {
            $types = collect($timeline)->pluck('type');
            $this->assertTrue($types->contains('client_created'));
            $this->assertTrue($types->contains('order_placed'));
            $this->assertTrue($types->contains('order_paid'));
            $this->assertTrue($types->contains('email_sent'));

            // Most recent first.
            $dates = collect($timeline)->pluck('date')->map(fn ($d) => strtotime($d));
            $this->assertSame($dates->sortDesc()->values()->all(), $dates->values()->all());

            return true;
        }));
    }
}
