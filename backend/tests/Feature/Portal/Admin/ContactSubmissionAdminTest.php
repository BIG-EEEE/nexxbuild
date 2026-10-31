<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\ContactSubmission;
use Tests\Feature\Portal\PortalTestCase;

class ContactSubmissionAdminTest extends PortalTestCase
{
    public function test_guests_cannot_access_inquiries(): void
    {
        $this->get('/portal/admin/inquiries')->assertRedirect('/login');
    }

    public function test_an_admin_can_view_inquiries(): void
    {
        ContactSubmission::factory()->count(3)->create();

        $this->actingAs($this->admin())
            ->get('/portal/admin/inquiries')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Inquiries/Index')->has('submissions', 3));
    }

    public function test_an_admin_can_mark_an_inquiry_handled(): void
    {
        $submission = ContactSubmission::factory()->create();

        $this->actingAs($this->admin())
            ->post("/portal/admin/inquiries/{$submission->id}/handle")
            ->assertRedirect();

        $this->assertNotNull($submission->fresh()->handled_at);
    }

    public function test_an_admin_can_convert_an_inquiry_into_a_client(): void
    {
        $submission = ContactSubmission::factory()->create([
            'name' => 'Jane Doe',
            'company' => 'Doe Studios',
            'email' => 'jane@doestudios.test',
        ]);

        $response = $this->actingAs($this->admin())
            ->post("/portal/admin/inquiries/{$submission->id}/convert");

        $response->assertRedirect();
        $this->assertDatabaseHas('clients', ['name' => 'Doe Studios', 'email' => 'jane@doestudios.test']);
        $this->assertNotNull($submission->fresh()->converted_client_id);
        $this->assertNotNull($submission->fresh()->handled_at);
    }

    public function test_a_client_role_cannot_access_inquiries(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/inquiries')
            ->assertForbidden();
    }

    public function test_an_admin_can_move_an_inquiry_through_the_pipeline(): void
    {
        $submission = ContactSubmission::factory()->create();

        $this->actingAs($this->admin())
            ->put("/portal/admin/inquiries/{$submission->id}/status", ['status' => 'reviewing'])
            ->assertRedirect();

        $this->assertSame('reviewing', $submission->fresh()->status->value);
        $this->assertNotNull($submission->fresh()->handled_at);
    }

    public function test_an_invalid_pipeline_status_is_rejected(): void
    {
        $submission = ContactSubmission::factory()->create();

        $this->actingAs($this->admin())
            ->put("/portal/admin/inquiries/{$submission->id}/status", ['status' => 'not-a-real-status'])
            ->assertSessionHasErrors('status');
    }

    public function test_converting_an_inquiry_sets_its_status_to_won(): void
    {
        $submission = ContactSubmission::factory()->create();

        $this->actingAs($this->admin())->post("/portal/admin/inquiries/{$submission->id}/convert");

        $this->assertSame('won', $submission->fresh()->status->value);
    }

    public function test_an_inquiry_cannot_be_converted_twice(): void
    {
        $submission = ContactSubmission::factory()->converted()->create();
        $originalClientId = $submission->converted_client_id;

        $this->actingAs($this->admin())->post("/portal/admin/inquiries/{$submission->id}/convert");

        $this->assertSame($originalClientId, $submission->fresh()->converted_client_id);
        $this->assertDatabaseCount('clients', 1);
    }

    public function test_a_developer_cannot_update_an_inquiry_status(): void
    {
        $submission = ContactSubmission::factory()->create();

        $this->actingAs($this->developer())
            ->put("/portal/admin/inquiries/{$submission->id}/status", ['status' => 'reviewing'])
            ->assertForbidden();
    }
}
