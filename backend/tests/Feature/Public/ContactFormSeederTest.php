<?php

namespace Tests\Feature\Public;

use App\Mail\FormSubmissionAdminMail;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use Database\Seeders\ContactFormSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Proves the seeded "contact" Form (NexxBuild Project Execution Brief,
 * 2026-10-30, Phase Two) is reachable at the exact slug and field names
 * the frontend's ContactFormPreview submits, end to end through the real
 * public submission endpoint — not just that the seeder runs without
 * error.
 */
class ContactFormSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
        (new ContactFormSeeder)->run();
    }

    public function test_the_contact_form_exists_active_at_the_expected_slug(): void
    {
        $form = Form::where('slug', 'contact')->firstOrFail();

        $this->assertSame('active', $form->status);
        $this->assertFalse($form->is_multistep);
    }

    public function test_the_frontends_exact_field_set_submits_successfully(): void
    {
        $response = $this->post('/forms/contact/submit', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'company' => 'Acme Ltd',
            'projectType' => 'web-design',
            'timeline' => 'Within three months',
            'budget' => '$5,000 - $10,000',
            'description' => 'We need a new marketing site for our product launch next quarter.',
            'link' => 'https://acme.example.com',
        ]);

        $response->assertRedirect();
        $submission = FormSubmission::whereHas('form', fn ($q) => $q->where('slug', 'contact'))->firstOrFail();
        $this->assertSame('Jane Doe', $submission->data['name']);
        $this->assertSame('jane@example.com', $submission->data['email']);
        $this->assertSame('Within three months', $submission->data['timeline']);
    }

    public function test_name_email_and_a_long_enough_description_are_required(): void
    {
        $response = $this->post('/forms/contact/submit', ['description' => 'Too short']);

        $response->assertSessionHasErrors(['name', 'email', 'description']);
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_an_unrecognised_timeline_value_is_rejected_same_as_the_frontends_own_fixed_list(): void
    {
        $response = $this->post('/forms/contact/submit', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'description' => 'We need a new marketing site for our product launch next quarter.',
            'timeline' => 'Not a real option',
        ]);

        $response->assertSessionHasErrors('timeline');
    }

    public function test_submitting_notifies_whichever_real_admins_exist_with_no_dedicated_mailbox_configured(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->post('/forms/contact/submit', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'description' => 'We need a new marketing site for our product launch next quarter.',
        ]);

        Mail::assertQueued(FormSubmissionAdminMail::class, fn ($mail) => $mail->hasTo($admin->email));
    }
}
