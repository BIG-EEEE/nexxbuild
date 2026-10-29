<?php

namespace Tests\Feature\Portal\Admin;

use App\Mail\TestEmail;
use App\Models\EmailLog;
use App\Models\EmailSetting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\Feature\Portal\PortalTestCase;

class EmailSettingsTest extends PortalTestCase
{
    public function test_guests_cannot_access_email_settings(): void
    {
        $this->get('/portal/admin/communications/email/settings')->assertRedirect('/login');
    }

    public function test_only_a_super_admin_can_view_email_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/communications/email/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Communications/EmailSettings')
                ->where('settings.hasPassword', false));
    }

    public function test_an_admin_cannot_view_email_settings(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/communications/email/settings')
            ->assertForbidden();
    }

    public function test_a_project_manager_cannot_view_email_settings(): void
    {
        $this->actingAs($this->projectManager())
            ->get('/portal/admin/communications/email/settings')
            ->assertForbidden();
    }

    public function test_the_password_is_never_sent_to_the_frontend(): void
    {
        EmailSetting::current()->update(['password' => 'super-secret-password']);

        $response = $this->actingAs($this->superAdmin())->get('/portal/admin/communications/email/settings');

        $response->assertOk();
        $response->assertDontSee('super-secret-password');
        $response->assertInertia(fn ($page) => $page->where('settings.hasPassword', true));
    }

    public function test_a_super_admin_can_update_email_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/email/settings', [
                'driver' => 'smtp',
                'host' => 'smtp.mailtrap.io',
                'port' => 587,
                'username' => 'user',
                'password' => 'secret',
                'encryption' => 'tls',
                'from_address' => 'hello@kwesimooredigital.com',
                'from_name' => 'KMD',
                'enabled' => true,
            ])
            ->assertRedirect();

        $settings = EmailSetting::current();
        $this->assertSame('smtp.mailtrap.io', $settings->host);
        $this->assertSame('secret', $settings->password);
        $this->assertTrue($settings->enabled);
    }

    public function test_leaving_the_password_blank_keeps_the_existing_value(): void
    {
        EmailSetting::current()->update(['password' => 'sk_existing']);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/email/settings', [
                'driver' => 'smtp',
                'host' => 'smtp.mailtrap.io',
                'port' => 587,
                'password' => '',
                'enabled' => false,
            ])
            ->assertRedirect();

        $this->assertSame('sk_existing', EmailSetting::current()->password);
    }

    public function test_a_successful_test_email_is_logged_as_sent(): void
    {
        Mail::fake();
        EmailSetting::current()->update(['host' => 'smtp.mailtrap.io', 'from_address' => 'hello@kwesimooredigital.com', 'enabled' => true]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/communications/email/test', ['to' => 'someone@example.com'])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(TestEmail::class);
        $this->assertDatabaseHas('email_logs', [
            'recipient_email' => 'someone@example.com',
            'template_key' => 'test_email',
            'status' => 'sent',
        ]);
    }

    public function test_a_failed_test_email_is_reported_honestly_and_logged_as_failed(): void
    {
        EmailSetting::current()->update(['host' => 'smtp.mailtrap.io', 'from_address' => 'hello@kwesimooredigital.com', 'enabled' => true]);
        Mail::shouldReceive('to')->andThrow(new RuntimeException('Connection refused'));

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/communications/email/test', ['to' => 'someone@example.com'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('email_logs', [
            'recipient_email' => 'someone@example.com',
            'status' => 'failed',
        ]);
    }

    public function test_a_test_email_is_refused_honestly_when_sending_is_not_enabled(): void
    {
        // Guards a real production incident: the SMTP fields were fully
        // filled in but "Enabled" was left off, so every "test" silently
        // succeeded against the `log` mailer (writes to storage/logs,
        // never actually transmits) and nothing ever arrived — with no
        // indication anything was wrong. The test button must refuse
        // outright rather than report a false positive.
        Mail::fake();
        EmailSetting::current()->update(['host' => 'smtp.mailtrap.io', 'from_address' => 'hello@kwesimooredigital.com', 'enabled' => false]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/communications/email/test', ['to' => 'someone@example.com'])
            ->assertRedirect()
            ->assertSessionHas('error');

        Mail::assertNotSent(TestEmail::class);
        $this->assertDatabaseMissing('email_logs', ['recipient_email' => 'someone@example.com']);
    }

    public function test_transport_scheme_maps_ssl_to_smtps_and_everything_else_to_smtp(): void
    {
        // Symfony Mailer's SMTP transport only accepts "smtp" or "smtps"
        // as a DSN scheme — never "tls"/"ssl" themselves. A real send
        // failed with "The 'tls' scheme is not supported" because the
        // raw encryption value was passed straight through as the scheme.
        $settings = EmailSetting::current();

        $settings->encryption = 'ssl';
        $this->assertSame('smtps', $settings->transportScheme());

        $settings->encryption = 'tls';
        $this->assertSame('smtp', $settings->transportScheme());

        $settings->encryption = null;
        $this->assertSame('smtp', $settings->transportScheme());
    }

    public function test_an_admin_cannot_send_a_test_email(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/communications/email/test', ['to' => 'someone@example.com'])
            ->assertForbidden();
    }

    public function test_email_log_lists_entries_and_is_super_admin_only(): void
    {
        EmailLog::factory()->count(2)->create();
        EmailLog::factory()->failed()->create();

        $this->actingAs($this->admin())
            ->get('/portal/admin/communications/email/log')
            ->assertForbidden();

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/communications/email/log')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Communications/EmailLog/Index')
                ->has('logs.data', 3));
    }

    public function test_email_log_can_be_filtered_by_status(): void
    {
        EmailLog::factory()->create();
        EmailLog::factory()->failed()->create();

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/communications/email/log?status=failed')
            ->assertInertia(fn ($page) => $page->has('logs.data', 1));
    }

    public function test_communications_hub_is_super_admin_only(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/communications')
            ->assertForbidden();

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/communications')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Communications/Index'));
    }

    /**
     * An install without the sms_settings table (e.g. a demo/preview
     * deployment intentionally held back from this feature) must not show
     * the SMS card at all, and must not blow up trying to compute it.
     */
    public function test_the_hub_hides_sms_when_its_table_does_not_exist(): void
    {
        Schema::drop('sms_settings');

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/communications')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('smsAvailable', false));
    }

    public function test_the_hub_shows_sms_when_its_table_exists(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/communications')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('smsAvailable', true));
    }

    public function test_sms_settings_404s_when_its_table_does_not_exist(): void
    {
        Schema::drop('sms_settings');

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/communications/sms/settings')
            ->assertNotFound();
    }

    public function test_sendmail_can_be_chosen_for_hosts_that_block_outgoing_smtp(): void
    {
        EmailSetting::current()->update(['host' => 'smtp.hostinger.com', 'password' => 'kept']);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/email/settings', [
                'driver' => 'sendmail',
                'host' => 'smtp.hostinger.com',
                'from_address' => 'hello@kwesimooredigital.com',
                'enabled' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $settings = EmailSetting::current()->refresh();
        $this->assertSame('sendmail', $settings->driver);
        $this->assertSame('kept', $settings->password);
        $this->assertTrue($settings->isConfigured());
        $this->assertTrue($settings->fill(['host' => null])->isConfigured(), 'sendmail needs no SMTP host');
    }

    public function test_an_unknown_mail_driver_is_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/email/settings', ['driver' => 'mailgun', 'enabled' => true])
            ->assertSessionHasErrors('driver');
    }
}
