<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\SmsSetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Portal\PortalTestCase;

class SmsSettingControllerTest extends PortalTestCase
{
    protected function tearDown(): void
    {
        Config::set('demo.enabled', false);

        parent::tearDown();
    }

    public function test_a_super_admin_can_view_sms_settings_with_no_secrets_leaked(): void
    {
        SmsSetting::current()->update([
            'api_endpoint' => 'https://api.example.com/sms/send',
            'api_key' => 'super-secret-key',
        ]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/communications/sms/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Communications/SmsSettings')
                ->where('hasApiKey', true)
                ->missing('api_key')
                ->missing('api_secret'));
    }

    public function test_saving_sms_settings_persists_them(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/sms/settings', [
                'enabled' => true,
                'provider_name' => 'Test Gateway',
                'api_endpoint' => 'https://api.example.com/sms/send',
                'http_method' => 'POST',
                'auth_method' => 'bearer',
                'api_key' => 'a-real-key',
                'to_param' => 'to',
                'message_param' => 'message',
            ])
            ->assertRedirect();

        $settings = SmsSetting::current();
        $this->assertTrue($settings->enabled);
        $this->assertSame('Test Gateway', $settings->provider_name);
        $this->assertSame('a-real-key', $settings->api_key);
    }

    public function test_blank_api_key_on_save_leaves_the_existing_key_untouched(): void
    {
        SmsSetting::current()->update(['api_key' => 'original-key']);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/sms/settings', [
                'enabled' => true,
                'api_endpoint' => 'https://api.example.com/sms/send',
                'http_method' => 'POST',
                'auth_method' => 'bearer',
                'api_key' => '',
                'to_param' => 'to',
                'message_param' => 'message',
            ])
            ->assertRedirect();

        $this->assertSame('original-key', SmsSetting::current()->api_key);
    }

    public function test_an_admin_without_manage_communications_cannot_touch_sms_settings(): void
    {
        $admin = $this->admin();

        // manage-communications is Super-Admin-only in this app's role
        // matrix (same boundary as email settings) -- a plain Admin
        // account is the right "lacks the permission" test subject here.
        $this->actingAs($admin)->get('/portal/admin/communications/sms/settings')->assertForbidden();
        $this->actingAs($admin)->put('/portal/admin/communications/sms/settings', [])->assertForbidden();
        $this->actingAs($admin)->post('/portal/admin/communications/sms/test', ['to' => '+233500000000'])->assertForbidden();
    }

    public function test_a_client_cannot_touch_sms_settings(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/communications/sms/settings')
            ->assertForbidden();
    }

    public function test_sending_a_test_message_fails_cleanly_when_not_enabled(): void
    {
        SmsSetting::current()->update(['enabled' => false]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/communications/sms/test', ['to' => '+233500000000'])
            ->assertSessionHas('error');
    }

    public function test_sending_a_test_message_succeeds_against_a_configured_provider(): void
    {
        SmsSetting::current()->update([
            'enabled' => true,
            'api_endpoint' => 'https://api.example.com/sms/send',
            'api_key' => 'a-real-key',
        ]);

        Http::fake(['api.example.com/*' => Http::response(['status' => 'ok'], 200)]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/communications/sms/test', ['to' => '+233500000000'])
            ->assertSessionHas('success');

        Http::assertSent(fn ($request) => $request->url() === 'https://api.example.com/sms/send');
    }

    public function test_a_provider_failure_is_reported_without_a_500(): void
    {
        SmsSetting::current()->update([
            'enabled' => true,
            'api_endpoint' => 'https://api.example.com/sms/send',
            'api_key' => 'a-real-key',
        ]);

        Http::fake(['api.example.com/*' => Http::response(['error' => 'bad request'], 400)]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/communications/sms/test', ['to' => '+233500000000'])
            ->assertSessionHas('error');
    }

    public function test_sms_actions_are_blocked_in_demo_mode(): void
    {
        Config::set('demo.enabled', true);

        SmsSetting::current()->update([
            'enabled' => true,
            'api_endpoint' => 'https://api.example.com/sms/send',
            'api_key' => 'a-real-key',
        ]);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/sms/settings', ['enabled' => false])
            ->assertSessionHas('error', config('demo.blocked_message'));

        $this->assertTrue(SmsSetting::current()->fresh()->enabled);
    }

    public function test_sending_test_sms_is_rate_limited_at_the_route_level(): void
    {
        SmsSetting::current()->update([
            'enabled' => true,
            'api_endpoint' => 'https://api.example.com/sms/send',
            'api_key' => 'a-real-key',
        ]);

        Http::fake(['api.example.com/*' => Http::response(['status' => 'ok'], 200)]);

        $this->actingAs($this->superAdmin());

        for ($i = 0; $i < 5; $i++) {
            $this->post('/portal/admin/communications/sms/test', ['to' => '+233500000000']);
        }

        $this->post('/portal/admin/communications/sms/test', ['to' => '+233500000000'])
            ->assertStatus(429);
    }
}
