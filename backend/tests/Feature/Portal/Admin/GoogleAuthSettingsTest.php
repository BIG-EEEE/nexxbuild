<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\GoogleAuthSetting;
use Tests\Feature\Portal\PortalTestCase;

class GoogleAuthSettingsTest extends PortalTestCase
{
    public function test_guests_cannot_access_google_auth_settings(): void
    {
        $this->get('/portal/admin/settings/google-auth')->assertRedirect('/login');
    }

    public function test_only_a_super_admin_can_view_google_auth_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/settings/google-auth')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Settings/GoogleAuthSettings')
                ->where('hasClientSecret', false));
    }

    public function test_an_admin_cannot_view_google_auth_settings(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/settings/google-auth')
            ->assertForbidden();
    }

    public function test_the_client_secret_is_never_sent_to_the_frontend(): void
    {
        GoogleAuthSetting::current()->update(['client_secret' => 'super-secret-value']);

        $response = $this->actingAs($this->superAdmin())->get('/portal/admin/settings/google-auth');

        $response->assertOk();
        $response->assertDontSee('super-secret-value');
        $response->assertInertia(fn ($page) => $page->where('hasClientSecret', true));
    }

    public function test_a_super_admin_can_update_google_auth_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/settings/google-auth', [
                'enabled' => true,
                'client_id' => 'new-client-id',
                'client_secret' => 'new-client-secret',
            ])
            ->assertRedirect();

        $settings = GoogleAuthSetting::current();
        $this->assertTrue($settings->enabled);
        $this->assertSame('new-client-id', $settings->client_id);
        $this->assertSame('new-client-secret', $settings->client_secret);
    }

    public function test_a_blank_client_secret_leaves_the_stored_value_unchanged(): void
    {
        GoogleAuthSetting::current()->update(['client_secret' => 'original-secret']);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/settings/google-auth', [
                'enabled' => true,
                'client_id' => 'updated-id',
                'client_secret' => '',
            ]);

        $this->assertSame('original-secret', GoogleAuthSetting::current()->client_secret);
    }
}
