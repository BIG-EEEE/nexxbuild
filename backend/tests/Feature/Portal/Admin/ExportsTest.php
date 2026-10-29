<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\Order;
use Tests\Feature\Portal\PortalTestCase;

class ExportsTest extends PortalTestCase
{
    public function test_guests_cannot_export_orders(): void
    {
        $this->get('/portal/admin/commerce/orders-export')->assertRedirect('/login');
    }

    public function test_an_admin_can_export_orders_as_csv(): void
    {
        $order = Order::factory()->create(['order_number' => 'KMD-EXPORT-001']);

        $response = $this->actingAs($this->admin())->get('/portal/admin/commerce/orders-export');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('KMD-EXPORT-001', $response->streamedContent());
    }

    public function test_a_developer_cannot_export_orders(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/commerce/orders-export')
            ->assertForbidden();
    }

    public function test_a_project_manager_cannot_export_orders(): void
    {
        // Project Manager has view-clients but not manage-orders — an
        // export endpoint must not grant broader access than the page
        // it mirrors.
        $this->actingAs($this->projectManager())
            ->get('/portal/admin/commerce/orders-export')
            ->assertForbidden();
    }

    public function test_an_admin_can_export_clients_as_csv(): void
    {
        Client::factory()->create(['name' => 'Acme Export Co']);

        $response = $this->actingAs($this->admin())->get('/portal/admin/clients-export');

        $response->assertOk();
        $this->assertStringContainsString('Acme Export Co', $response->streamedContent());
    }

    public function test_a_developer_cannot_export_clients(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/clients-export')
            ->assertForbidden();
    }

    public function test_an_admin_can_export_inquiries_as_csv(): void
    {
        ContactSubmission::factory()->create(['name' => 'Exportable Lead']);

        $response = $this->actingAs($this->admin())->get('/portal/admin/inquiries-export');

        $response->assertOk();
        $this->assertStringContainsString('Exportable Lead', $response->streamedContent());
    }

    public function test_a_client_cannot_export_anything(): void
    {
        $client = $this->clientUser();

        $this->actingAs($client)->get('/portal/admin/commerce/orders-export')->assertForbidden();
        $this->actingAs($client)->get('/portal/admin/clients-export')->assertForbidden();
        $this->actingAs($client)->get('/portal/admin/inquiries-export')->assertForbidden();
    }

    public function test_analytics_export_respects_the_selected_date_range(): void
    {
        Order::factory()->paid()->create(['currency' => 'GHS', 'total' => '75.00', 'created_at' => now()]);
        Order::factory()->paid()->create(['currency' => 'GHS', 'total' => '9999.00', 'created_at' => now()->subYears(2)]);

        $response = $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics/export?range=30d');

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('75', $content);
        $this->assertStringNotContainsString('9999', $content);
    }

    public function test_a_developer_cannot_export_analytics(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/analytics/export')
            ->assertForbidden();
    }
}
