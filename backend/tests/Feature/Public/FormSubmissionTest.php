<?php

namespace Tests\Feature\Public;

use App\Mail\FormSubmissionAdminMail;
use App\Mail\FormSubmissionConfirmationMail;
use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\RecaptchaSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FormSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Form::recipientEmails()'s "no explicit recipients configured"
        // fallback queries staff roles — always seeded in a real install
        // via RolePermissionSeeder, so this mirrors that for the tests
        // below that don't set admin_recipient_emails explicitly.
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function fieldValidation(bool $required = false): array
    {
        return ['required' => $required, 'min' => null, 'max' => null, 'file_types' => null, 'max_file_size_kb' => null];
    }

    public function test_a_valid_submission_to_an_active_form_succeeds(): void
    {
        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => 'full',
            'validation' => $this->fieldValidation(required: true),
        ]);

        $response = $this->post("/forms/{$form->slug}/submit", ['email' => 'visitor@example.com']);

        $response->assertRedirect();
        $this->assertDatabaseHas('form_submissions', ['form_id' => $form->id]);
        $submission = FormSubmission::where('form_id', $form->id)->firstOrFail();
        $this->assertSame('visitor@example.com', $submission->data['email']);
    }

    public function test_a_draft_form_returns_404(): void
    {
        $form = Form::factory()->create(['status' => 'draft']);
        $form->fields()->create([
            'type' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        $this->post("/forms/{$form->slug}/submit", ['email' => 'x@example.com'])->assertNotFound();
    }

    public function test_a_required_field_left_blank_is_rejected(): void
    {
        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'text', 'name' => 'full_name', 'label' => 'Full name', 'width' => 'full',
            'validation' => $this->fieldValidation(required: true),
        ]);

        $response = $this->post("/forms/{$form->slug}/submit", ['full_name' => '']);

        $response->assertSessionHasErrors('full_name');
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_a_conditionally_hidden_required_field_is_not_enforced(): void
    {
        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'select', 'name' => 'employed', 'label' => 'Employed?', 'width' => 'full',
            'options' => [['label' => 'Yes', 'value' => 'yes'], ['label' => 'No', 'value' => 'no']],
            'validation' => $this->fieldValidation(),
        ]);
        $form->fields()->create([
            'type' => 'text', 'name' => 'employer_name', 'label' => 'Employer name', 'width' => 'full',
            'validation' => $this->fieldValidation(required: true),
            'conditional_logic' => ['field' => 'employed', 'operator' => 'equals', 'value' => 'yes'],
        ]);

        // "No" was chosen — employer_name's condition isn't met, so it must
        // NOT be required even though it's left blank.
        $response = $this->post("/forms/{$form->slug}/submit", ['employed' => 'no', 'employer_name' => '']);

        $response->assertSessionDoesntHaveErrors('employer_name');
        $this->assertDatabaseCount('form_submissions', 1);
    }

    public function test_a_conditionally_visible_required_field_is_enforced(): void
    {
        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'select', 'name' => 'employed', 'label' => 'Employed?', 'width' => 'full',
            'options' => [['label' => 'Yes', 'value' => 'yes'], ['label' => 'No', 'value' => 'no']],
            'validation' => $this->fieldValidation(),
        ]);
        $form->fields()->create([
            'type' => 'text', 'name' => 'employer_name', 'label' => 'Employer name', 'width' => 'full',
            'validation' => $this->fieldValidation(required: true),
            'conditional_logic' => ['field' => 'employed', 'operator' => 'equals', 'value' => 'yes'],
        ]);

        $response = $this->post("/forms/{$form->slug}/submit", ['employed' => 'yes', 'employer_name' => '']);

        $response->assertSessionHasErrors('employer_name');
    }

    public function test_the_honeypot_field_silently_fakes_success_without_persisting(): void
    {
        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => 'full',
            'validation' => $this->fieldValidation(required: true),
        ]);

        $response = $this->post("/forms/{$form->slug}/submit", ['email' => 'bot@example.com', '_hp' => 'im-a-bot']);

        $response->assertRedirect();
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_recaptcha_is_enforced_when_enabled(): void
    {
        Http::fake(['*/recaptcha/api/siteverify*' => Http::response(['success' => false])]);

        $recaptcha = RecaptchaSetting::current();
        $recaptcha->update(['enabled' => true, 'mode' => 'v3', 'site_key' => 'site', 'secret_key' => 'secret']);

        $form = Form::factory()->create(['status' => 'active', 'recaptcha_enabled' => true]);
        $form->fields()->create([
            'type' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        $response = $this->post("/forms/{$form->slug}/submit", ['email' => 'x@example.com', 'recaptcha_token' => 'bad-token']);

        $response->assertSessionHasErrors('recaptcha_token');
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_a_file_upload_is_stored_privately_and_recorded(): void
    {
        Storage::fake('local');

        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'file', 'name' => 'resume', 'label' => 'Resume', 'width' => 'full',
            'validation' => ['required' => true, 'min' => null, 'max' => null, 'file_types' => ['pdf'], 'max_file_size_kb' => 5120],
        ]);

        $file = UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf');

        $response = $this->post("/forms/{$form->slug}/submit", ['resume' => $file]);

        $response->assertRedirect();
        $submission = FormSubmission::where('form_id', $form->id)->firstOrFail();
        $this->assertStringStartsWith('form-uploads/', $submission->data['resume']);
        Storage::disk('local')->assertExists($submission->data['resume']);
    }

    /**
     * Regression test for a real bug: notify_admin with no explicit
     * recipients falls back to querying staff roles — if zero users
     * currently hold Admin/Super Admin (a real edge case, not just a
     * test artifact), Mail::to([])->send() throws and would 500 the
     * whole submission for a real visitor. Must degrade gracefully.
     */
    public function test_a_submission_still_succeeds_when_the_admin_recipient_list_is_empty(): void
    {
        Mail::fake();

        $form = Form::factory()->create([
            'status' => 'active',
            'notify_admin' => true,
            'admin_recipient_emails' => null,
        ]);
        $form->fields()->create([
            'type' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        // Roles exist (seeded in setUp) but deliberately no User has been
        // assigned one — recipientEmails()'s fallback query is empty.
        $response = $this->post("/forms/{$form->slug}/submit", ['email' => 'x@example.com']);

        $response->assertRedirect();
        $this->assertDatabaseCount('form_submissions', 1);
        Mail::assertNotQueued(FormSubmissionAdminMail::class);
    }

    /**
     * Regression test for a second real bug found alongside the one
     * above (Project Execution Brief, 2026-10-30): if the Super Admin /
     * Admin roles themselves don't exist yet (a fresh install, or any
     * environment where RolePermissionSeeder hasn't run), Spatie's
     * `User::role()` scope throws RoleDoesNotExist rather than returning
     * no matches — which would 500 a real visitor's submission instead
     * of just sending no admin notification.
     */
    public function test_a_submission_still_succeeds_when_the_admin_roles_do_not_exist_yet(): void
    {
        Mail::fake();
        Role::query()->delete();

        $form = Form::factory()->create([
            'status' => 'active',
            'notify_admin' => true,
            'admin_recipient_emails' => null,
        ]);
        $form->fields()->create([
            'type' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        $response = $this->post("/forms/{$form->slug}/submit", ['email' => 'x@example.com']);

        $response->assertRedirect();
        $this->assertDatabaseCount('form_submissions', 1);
        Mail::assertNotQueued(FormSubmissionAdminMail::class);
    }

    /**
     * Regression test for a third real bug found in the same area
     * (Project Execution Brief, 2026-10-30): a broken mail transport
     * (exactly the Hostinger SMTP credential failure this brief
     * diagnosed) 500'd the whole request, even though the submission
     * itself had already been saved — the visitor was told their
     * message failed to send when it had actually been received.
     */
    public function test_a_broken_mail_transport_does_not_500_a_submission_that_already_saved(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.encryption' => null,
        ]);

        $form = Form::factory()->create([
            'status' => 'active',
            'notify_admin' => true,
            'admin_recipient_emails' => 'owner@example.com',
        ]);
        $form->fields()->create([
            'type' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        $response = $this->post("/forms/{$form->slug}/submit", ['email' => 'x@example.com']);

        $response->assertRedirect();
        $this->assertDatabaseCount('form_submissions', 1);
    }

    public function test_notify_admin_sends_a_real_email_to_configured_recipients(): void
    {
        Mail::fake();

        $form = Form::factory()->create([
            'status' => 'active',
            'notify_admin' => true,
            'admin_recipient_emails' => 'owner@example.com',
        ]);
        $form->fields()->create([
            'type' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        $this->post("/forms/{$form->slug}/submit", ['email' => 'x@example.com']);

        Mail::assertQueued(FormSubmissionAdminMail::class, function ($mail) {
            return $mail->hasTo('owner@example.com');
        });
    }

    public function test_confirmation_email_is_sent_to_the_email_field_value(): void
    {
        Mail::fake();

        $form = Form::factory()->create([
            'status' => 'active',
            'notify_admin' => false,
            'send_confirmation' => true,
        ]);
        $form->fields()->create([
            'type' => 'email', 'name' => 'email', 'label' => 'Email', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        $this->post("/forms/{$form->slug}/submit", ['email' => 'applicant@example.com']);

        Mail::assertQueued(FormSubmissionConfirmationMail::class, function ($mail) {
            return $mail->hasTo('applicant@example.com');
        });
    }

    public function test_a_submission_from_a_signed_in_client_is_associated_with_their_account(): void
    {
        $client = Client::factory()->create();
        $user = User::factory()->create(['client_id' => $client->id]);
        $user->assignRole('Client');

        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'text', 'name' => 'project_name', 'label' => 'Project Name', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        $this->actingAs($user)
            ->post("/forms/{$form->slug}/submit", ['project_name' => 'My New Site'])
            ->assertRedirect();

        $submission = FormSubmission::where('form_id', $form->id)->firstOrFail();
        $this->assertSame($user->id, $submission->user_id);
        $this->assertSame($client->id, $submission->client_id);
    }

    public function test_a_guest_submission_has_no_client_or_user_association(): void
    {
        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'text', 'name' => 'project_name', 'label' => 'Project Name', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        $this->post("/forms/{$form->slug}/submit", ['project_name' => 'Guest Project'])->assertRedirect();

        $submission = FormSubmission::where('form_id', $form->id)->firstOrFail();
        $this->assertNull($submission->user_id);
        $this->assertNull($submission->client_id);
    }

    public function test_a_repeater_field_round_trips_multiple_rows(): void
    {
        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'repeater', 'name' => 'services', 'label' => 'Services', 'width' => 'full',
            'options' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true],
                ['name' => 'price', 'label' => 'Price', 'type' => 'number', 'required' => false],
            ],
            'validation' => $this->fieldValidation(required: true),
        ]);

        $response = $this->post("/forms/{$form->slug}/submit", [
            'services' => [
                ['name' => 'Web Design', 'price' => '500'],
                ['name' => 'SEO', 'price' => '200'],
                ['name' => 'Hosting Setup', 'price' => ''],
            ],
        ]);

        $response->assertRedirect();
        $submission = FormSubmission::where('form_id', $form->id)->firstOrFail();
        $this->assertCount(3, $submission->data['services']);
        $this->assertSame('Web Design', $submission->data['services'][0]['name']);
        $this->assertSame('SEO', $submission->data['services'][1]['name']);
        $this->assertSame('Hosting Setup', $submission->data['services'][2]['name']);
    }

    public function test_a_repeater_row_missing_a_required_sub_field_is_rejected(): void
    {
        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'repeater', 'name' => 'services', 'label' => 'Services', 'width' => 'full',
            'options' => [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true]],
            'validation' => $this->fieldValidation(),
        ]);

        $response = $this->post("/forms/{$form->slug}/submit", [
            'services' => [['name' => 'Web Design'], ['name' => '']],
        ]);

        $response->assertSessionHasErrors('services.1.name');
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_a_file_upload_inside_a_repeater_row_is_stored_and_kept_scoped_to_its_own_row(): void
    {
        Storage::fake('local');

        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'repeater', 'name' => 'portfolio_projects', 'label' => 'Portfolio Projects', 'width' => 'full',
            'options' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['name' => 'image', 'label' => 'Image', 'type' => 'file', 'required' => false],
            ],
            'validation' => $this->fieldValidation(),
        ]);

        $imageOne = UploadedFile::fake()->image('project-one.jpg');
        $imageTwo = UploadedFile::fake()->image('project-two.jpg');

        $response = $this->post("/forms/{$form->slug}/submit", [
            'portfolio_projects' => [
                ['title' => 'Project One', 'image' => $imageOne],
                ['title' => 'Project Two', 'image' => $imageTwo],
            ],
        ]);

        $response->assertRedirect();
        $submission = FormSubmission::where('form_id', $form->id)->firstOrFail();
        $rows = $submission->data['portfolio_projects'];

        $this->assertCount(2, $rows);
        $this->assertStringStartsWith("form-uploads/{$form->id}/portfolio_projects/0", $rows[0]['image']);
        $this->assertStringStartsWith("form-uploads/{$form->id}/portfolio_projects/1", $rows[1]['image']);
        $this->assertNotSame($rows[0]['image'], $rows[1]['image']);
        Storage::disk('local')->assertExists($rows[0]['image']);
        Storage::disk('local')->assertExists($rows[1]['image']);
    }

    public function test_a_script_tag_in_a_text_field_does_not_break_anything_and_is_stored_as_plain_text(): void
    {
        $form = Form::factory()->create(['status' => 'active']);
        $form->fields()->create([
            'type' => 'text', 'name' => 'message', 'label' => 'Message', 'width' => 'full',
            'validation' => $this->fieldValidation(),
        ]);

        $this->post("/forms/{$form->slug}/submit", ['message' => '<script>alert(1)</script>'])
            ->assertRedirect();

        $submission = FormSubmission::where('form_id', $form->id)->firstOrFail();
        // Stored as plain submitted text — escaping happens at render
        // time (React escapes by default), not by mutating the record.
        $this->assertSame('<script>alert(1)</script>', $submission->data['message']);
    }
}
