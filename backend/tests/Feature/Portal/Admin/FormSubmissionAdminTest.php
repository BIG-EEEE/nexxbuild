<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Project;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Portal\PortalTestCase;

class FormSubmissionAdminTest extends PortalTestCase
{
    public function test_a_guest_cannot_view_submissions(): void
    {
        $form = Form::factory()->create();

        $this->get("/portal/admin/forms/{$form->slug}/submissions")->assertRedirect('/login');
    }

    public function test_a_developer_cannot_view_submissions(): void
    {
        $form = Form::factory()->create();

        $this->actingAs($this->developer())
            ->get("/portal/admin/forms/{$form->slug}/submissions")
            ->assertForbidden();
    }

    public function test_an_admin_can_view_submissions_for_a_form(): void
    {
        $form = Form::factory()->create();
        FormSubmission::create(['form_id' => $form->id, 'data' => ['email' => 'a@example.com']]);

        $this->actingAs($this->admin())
            ->get("/portal/admin/forms/{$form->slug}/submissions")
            ->assertOk();
    }

    public function test_a_submission_belonging_to_a_different_form_404s(): void
    {
        $formA = Form::factory()->create();
        $formB = Form::factory()->create();
        $submission = FormSubmission::create(['form_id' => $formB->id, 'data' => []]);

        $this->actingAs($this->admin())
            ->get("/portal/admin/forms/{$formA->slug}/submissions/{$submission->id}")
            ->assertNotFound();
    }

    public function test_an_admin_can_update_submission_status(): void
    {
        $form = Form::factory()->create();
        $submission = FormSubmission::create(['form_id' => $form->id, 'data' => []]);

        $this->actingAs($this->admin())
            ->put("/portal/admin/forms/{$form->slug}/submissions/{$submission->id}", ['status' => 'processed'])
            ->assertRedirect();

        $this->assertSame('processed', $submission->fresh()->status);
    }

    public function test_an_admin_can_delete_a_submission(): void
    {
        $form = Form::factory()->create();
        $submission = FormSubmission::create(['form_id' => $form->id, 'data' => []]);

        $this->actingAs($this->admin())
            ->delete("/portal/admin/forms/{$form->slug}/submissions/{$submission->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('form_submissions', ['id' => $submission->id]);
    }

    public function test_a_guest_cannot_download_a_submission_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('form-uploads/1/secret.pdf', 'content');

        $form = Form::factory()->create();
        $form->fields()->create([
            'type' => 'file', 'name' => 'resume', 'label' => 'Resume', 'width' => 'full',
            'validation' => ['required' => false, 'min' => null, 'max' => null, 'file_types' => ['pdf'], 'max_file_size_kb' => 5120],
        ]);
        $submission = FormSubmission::create(['form_id' => $form->id, 'data' => ['resume' => 'form-uploads/1/secret.pdf']]);

        $this->get("/portal/admin/forms/{$form->slug}/submissions/{$submission->id}/files/resume")
            ->assertRedirect('/login');
    }

    public function test_an_admin_can_download_a_real_submission_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('form-uploads/1/resume.pdf', 'content');

        $form = Form::factory()->create();
        $form->fields()->create([
            'type' => 'file', 'name' => 'resume', 'label' => 'Resume', 'width' => 'full',
            'validation' => ['required' => false, 'min' => null, 'max' => null, 'file_types' => ['pdf'], 'max_file_size_kb' => 5120],
        ]);
        $submission = FormSubmission::create(['form_id' => $form->id, 'data' => ['resume' => 'form-uploads/1/resume.pdf']]);

        $this->actingAs($this->admin())
            ->get("/portal/admin/forms/{$form->slug}/submissions/{$submission->id}/files/resume")
            ->assertOk();
    }

    public function test_converting_a_submission_creates_a_real_project_with_inquiry_status(): void
    {
        $client = Client::factory()->create();
        $form = Form::factory()->create(['slug' => 'start-a-project']);
        $submission = FormSubmission::create([
            'form_id' => $form->id,
            'client_id' => $client->id,
            'data' => ['project_name' => 'New Bakery Website', 'project_summary' => 'A site for a local bakery.'],
        ]);

        $this->actingAs($this->admin())
            ->post("/portal/admin/forms/{$form->slug}/submissions/{$submission->id}/convert-to-project")
            ->assertRedirect();

        $submission->refresh();
        $this->assertNotNull($submission->converted_project_id);
        $this->assertSame('converted', $submission->status);

        $project = Project::find($submission->converted_project_id);
        $this->assertNotNull($project);
        $this->assertSame('New Bakery Website', $project->name);
        $this->assertSame($client->id, $project->client_id);
        $this->assertSame('inquiry', $project->status->value);
    }

    public function test_a_submission_cannot_be_converted_twice(): void
    {
        $form = Form::factory()->create(['slug' => 'start-a-project']);
        $existingProject = Project::factory()->create();
        $submission = FormSubmission::create([
            'form_id' => $form->id,
            'data' => ['project_name' => 'Already Converted'],
            'status' => 'converted',
            'converted_project_id' => $existingProject->id,
        ]);

        $countBefore = Project::count();

        $this->actingAs($this->admin())
            ->post("/portal/admin/forms/{$form->slug}/submissions/{$submission->id}/convert-to-project")
            ->assertRedirect();

        $this->assertSame($countBefore, Project::count());
    }

    public function test_downloading_a_field_name_that_isnt_a_file_field_404s(): void
    {
        $form = Form::factory()->create();
        $form->fields()->create([
            'type' => 'text', 'name' => 'full_name', 'label' => 'Name', 'width' => 'full',
            'validation' => ['required' => false, 'min' => null, 'max' => null, 'file_types' => null, 'max_file_size_kb' => null],
        ]);
        $submission = FormSubmission::create(['form_id' => $form->id, 'data' => ['full_name' => 'not a path']]);

        $this->actingAs($this->admin())
            ->get("/portal/admin/forms/{$form->slug}/submissions/{$submission->id}/files/full_name")
            ->assertNotFound();
    }
}
