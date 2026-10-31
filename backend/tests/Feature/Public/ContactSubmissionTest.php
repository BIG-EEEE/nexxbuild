<?php

namespace Tests\Feature\Public;

use App\Models\ContactSubmission;
use App\Models\RecaptchaSetting;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContactSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A submission notifies view-clients staff (M9 §12) — the
        // permission has to actually exist for that lookup to run.
        $this->seed(RolePermissionSeeder::class);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'company' => 'Analytical Engines Ltd',
            'service' => 'Custom Web Applications',
            'message' => 'We need a dashboard built on top of our existing data.',
            'website' => '',
        ], $overrides);
    }

    public function test_a_valid_submission_is_stored(): void
    {
        $response = $this->post('/contact', $this->validPayload());

        $response->assertRedirect();
        $response->assertSessionHas('status', 'sent');

        $this->assertDatabaseHas('contact_submissions', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'company' => 'Analytical Engines Ltd',
            'service' => 'Custom Web Applications',
        ]);
    }

    public function test_name_email_and_message_are_required(): void
    {
        $response = $this->post('/contact', $this->validPayload([
            'name' => '',
            'email' => '',
            'message' => '',
        ]));

        $response->assertSessionHasErrors(['name', 'email', 'message']);
        $this->assertDatabaseCount('contact_submissions', 0);
    }

    public function test_email_must_be_a_valid_email_address(): void
    {
        $response = $this->post('/contact', $this->validPayload(['email' => 'not-an-email']));

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('contact_submissions', 0);
    }

    public function test_company_and_service_are_optional(): void
    {
        $response = $this->post('/contact', $this->validPayload([
            'company' => '',
            'service' => '',
        ]));

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('contact_submissions', 1);
    }

    public function test_a_filled_honeypot_field_rejects_the_submission_as_spam(): void
    {
        $response = $this->post('/contact', $this->validPayload(['website' => 'https://spam.example']));

        $response->assertSessionHasErrors('website');
        $this->assertDatabaseCount('contact_submissions', 0);
    }

    public function test_repeated_submissions_are_rate_limited(): void
    {
        // The array cache store persists for the process, so earlier tests'
        // /contact hits could otherwise leak into this bucket.
        Cache::flush();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', $this->validPayload(['email' => "ada{$i}@example.com"]));
        }

        $response = $this->post('/contact', $this->validPayload(['email' => 'ada6@example.com']));

        $response->assertStatus(429);
        $this->assertDatabaseCount('contact_submissions', 5);
    }

    public function test_ip_address_and_user_agent_are_recorded(): void
    {
        $this->post('/contact', $this->validPayload(), ['User-Agent' => 'TestAgent/1.0']);

        $submission = ContactSubmission::first();

        $this->assertNotNull($submission);
        $this->assertNotNull($submission->ip_address);
        $this->assertSame('TestAgent/1.0', $submission->user_agent);
    }

    public function test_submission_still_succeeds_when_recaptcha_is_not_configured(): void
    {
        // The default, out-of-the-box state — reCAPTCHA must never block a
        // real install that simply hasn't set it up yet.
        $response = $this->post('/contact', $this->validPayload());

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('contact_submissions', 1);
    }

    public function test_submission_is_rejected_without_a_token_when_recaptcha_is_enabled(): void
    {
        RecaptchaSetting::current()->update([
            'enabled' => true,
            'site_key' => 'site-key',
            'secret_key' => 'secret-key',
        ]);

        $response = $this->post('/contact', $this->validPayload());

        $response->assertSessionHasErrors('recaptcha_token');
        $this->assertDatabaseCount('contact_submissions', 0);
    }

    /**
     * Proves a forged/bypassed client-side token is worthless — the
     * server always re-verifies against Google directly.
     */
    public function test_submission_is_rejected_with_a_bogus_token_when_recaptcha_is_enabled(): void
    {
        RecaptchaSetting::current()->update([
            'enabled' => true,
            'site_key' => 'site-key',
            'secret_key' => 'secret-key',
        ]);
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false]),
        ]);

        $response = $this->post('/contact', $this->validPayload(['recaptcha_token' => 'attacker-forged-token']));

        $response->assertSessionHasErrors('recaptcha_token');
        $this->assertDatabaseCount('contact_submissions', 0);
    }

    public function test_submission_succeeds_with_a_genuinely_verified_token(): void
    {
        RecaptchaSetting::current()->update([
            'enabled' => true,
            'mode' => 'v3',
            'site_key' => 'site-key',
            'secret_key' => 'secret-key',
            'score_threshold' => 0.5,
        ]);
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'contact',
            ]),
        ]);

        $response = $this->post('/contact', $this->validPayload(['recaptcha_token' => 'real-token']));

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('contact_submissions', 1);
    }
}
