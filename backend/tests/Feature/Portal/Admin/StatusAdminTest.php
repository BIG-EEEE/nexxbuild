<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Incident;
use App\Models\SiteSetting;
use App\Models\StatusService;
use Tests\Feature\Portal\PortalTestCase;

class StatusAdminTest extends PortalTestCase
{
    public function test_a_super_admin_can_view_the_status_admin_page(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/status')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Status/Index'));
    }

    public function test_an_admin_without_manage_settings_is_forbidden(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/status')
            ->assertForbidden();
    }

    public function test_a_client_cannot_reach_status_administration(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/status')
            ->assertForbidden();
    }

    public function test_a_developer_cannot_reach_status_administration(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/status')
            ->assertForbidden();
    }

    public function test_a_super_admin_can_toggle_a_service_public(): void
    {
        $service = StatusService::factory()->create(['is_public' => true]);

        $this->actingAs($this->superAdmin())
            ->put("/portal/admin/status/services/{$service->id}", [
                'name' => $service->name,
                'description' => 'Updated',
                'is_public' => false,
                'sort_order' => 0,
            ])
            ->assertRedirect();

        $this->assertFalse($service->fresh()->is_public);
    }

    public function test_a_super_admin_can_update_status_page_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/status/settings', [
                'status_page_enabled' => true,
                'docs_url' => 'https://docs.example.com',
                'status_support_title' => 'Need help?',
                'status_support_description' => 'Reach out any time.',
                'status_support_link' => 'mailto:hello@example.com',
            ])
            ->assertRedirect();

        $this->assertSame('https://docs.example.com', SiteSetting::current()->docs_url);
    }

    public function test_a_super_admin_can_create_an_incident(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/status/incidents', [
                'title' => 'Real database slowness',
                'status' => 'investigating',
                'description' => 'Queries are slower than usual.',
                'is_public' => true,
                'started_at' => now()->toDateTimeString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('status_incidents', ['title' => 'Real database slowness']);
    }

    public function test_a_client_cannot_create_an_incident(): void
    {
        $this->actingAs($this->clientUser())
            ->post('/portal/admin/status/incidents', [
                'title' => 'Should not be allowed',
                'status' => 'investigating',
                'started_at' => now()->toDateTimeString(),
            ])
            ->assertForbidden();
    }

    public function test_posting_an_incident_update_records_the_authenticated_author(): void
    {
        $admin = $this->superAdmin();
        $incident = Incident::factory()->create(['status' => 'investigating']);

        $this->actingAs($admin)
            ->post("/portal/admin/status/incidents/{$incident->id}/updates", [
                'status' => 'monitoring',
                'message' => 'We are watching this closely.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('status_incident_updates', [
            'status_incident_id' => $incident->id,
            'author_id' => $admin->id,
            'status' => 'monitoring',
        ]);
        $this->assertSame('monitoring', $incident->fresh()->status);
    }

    public function test_resolving_an_incident_sets_resolved_at(): void
    {
        $incident = Incident::factory()->create(['status' => 'monitoring', 'resolved_at' => null]);

        $this->actingAs($this->superAdmin())
            ->post("/portal/admin/status/incidents/{$incident->id}/updates", [
                'status' => 'resolved',
                'message' => 'Fixed.',
            ]);

        $this->assertNotNull($incident->fresh()->resolved_at);
    }
}
