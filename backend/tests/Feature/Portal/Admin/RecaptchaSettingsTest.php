<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\RecaptchaSetting;
use Tests\Feature\Portal\PortalTestCase;

class RecaptchaSettingsTest extends PortalTestCase
{
    public function test_guests_cannot_access_recaptcha_settings(): void
    {
        $this->get('/portal/admin/settings/recaptcha')->assertRedirect('/login');
    }

    public function test_only_a_super_admin_can_view_recaptcha_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/settings/recaptcha')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Settings/RecaptchaSettings')
                ->where('hasSecretKey', false));
    }

    public function test_an_admin_cannot_view_recaptcha_settings(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/settings/recaptcha')
            ->assertForbidden();
    }

    public function test_the_secret_key_is_never_sent_to_the_frontend(): void
    {
        RecaptchaSetting::current()->update(['secret_key' => 'super-secret-value']);

        $response = $this->actingAs($this->superAdmin())->get('/portal/admin/settings/recaptcha');

        $response->assertOk();
        $response->assertDontSee('super-secret-value');
        $response->assertInertia(fn ($page) => $page->where('hasSecretKey', true));
    }

    public function test_a_super_admin_can_update_recaptcha_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/settings/recaptcha', [
                'enabled' => true,
                'mode' => 'v3',
                'site_key' => 'new-site-key',
                'secret_key' => 'new-secret-key',
                'score_threshold' => 0.7,
            ])
            ->assertRedirect();

        $settings = RecaptchaSetting::current();
        $this->assertTrue($settings->enabled);
        $this->assertSame('new-site-key', $settings->site_key);
        $this->assertSame('new-secret-key', $settings->secret_key);
        $this->assertSame(0.7, $settings->score_threshold);
    }

    public function test_an_invalid_mode_is_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/settings/recaptcha', [
                'enabled' => true,
                'mode' => 'v99',
                'score_threshold' => 0.5,
            ])
            ->assertSessionHasErrors('mode');
    }
}
