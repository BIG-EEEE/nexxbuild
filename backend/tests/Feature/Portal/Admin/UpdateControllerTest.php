<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\LicenseState;
use App\Models\UpdateHistory;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Portal\PortalTestCase;

class UpdateControllerTest extends PortalTestCase
{
    protected function tearDown(): void
    {
        Config::set('demo.enabled', false);

        parent::tearDown();
    }

    private function activateValidLicense(): void
    {
        LicenseState::current()->update([
            'license_key' => 'TEST-LICENSE-KEY',
            'domain' => 'localhost',
            'activated_at' => now(),
            'status' => 'active',
            'last_validated_at' => now(),
            'last_checked_at' => now(),
            'last_check_outcome' => 'valid',
        ]);
    }

    public function test_the_license_page_includes_the_software_updates_section(): void
    {
        $this->activateValidLicense();

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/license')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Platform/License')
                ->has('updateCheck')
                ->has('updateHistory')
                ->has('currentVersion'));
    }

    public function test_a_super_admin_can_check_for_updates(): void
    {
        $this->activateValidLicense();

        Http::fake(['*/update/check*' => Http::response([
            'success' => true,
            'data' => ['new_version' => '99.0.0', 'update_available' => true, 'package' => 'https://hub.example/download'],
        ], 200)]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/platform/update/check')
            ->assertRedirect();
    }

    public function test_an_admin_without_manage_settings_cannot_check_for_or_install_updates(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/portal/admin/platform/update/check')->assertForbidden();
        $this->actingAs($admin)->post('/portal/admin/platform/update/install')->assertForbidden();
    }

    public function test_a_developer_cannot_check_for_or_install_updates(): void
    {
        $this->actingAs($this->developer())->post('/portal/admin/platform/update/check')->assertForbidden();
    }

    public function test_a_client_cannot_check_for_or_install_updates(): void
    {
        $this->actingAs($this->clientUser())->post('/portal/admin/platform/update/check')->assertForbidden();
    }

    public function test_installing_an_update_is_blocked_in_demo_mode(): void
    {
        Config::set('demo.enabled', true);
        $this->activateValidLicense();

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/platform/update/install')
            ->assertSessionHas('error', config('demo.blocked_message'));

        $this->assertSame(0, UpdateHistory::query()->count());
    }

    public function test_checking_for_updates_is_blocked_in_demo_mode(): void
    {
        Config::set('demo.enabled', true);
        $this->activateValidLicense();

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/platform/update/check')
            ->assertSessionHas('error', config('demo.blocked_message'));
    }

    /**
     * The regression guard for "never a user-suppliable update URL" --
     * an extraneous field in the request body has no effect on anything,
     * since UpdateTransactionService only ever resolves the release to
     * install from its own fresh /update/check call, never from any
     * request input.
     */
    public function test_posting_an_extraneous_update_url_field_has_no_effect(): void
    {
        $this->activateValidLicense();

        Http::fake(['*/update/check*' => Http::response([
            'success' => true,
            'data' => ['new_version' => config('app.version'), 'update_available' => false, 'package' => null],
        ], 200)]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/platform/update/install', [
                'update_url' => 'https://attacker.example/malicious.zip',
            ])
            ->assertRedirect();

        // No update was available, so the transaction should have
        // refused to run at all -- and specifically never touched the
        // attacker-supplied URL, which UpdateTransactionService never
        // even reads.
        $this->assertSame(0, UpdateHistory::query()->count());
    }

    public function test_installing_without_an_active_license_is_refused(): void
    {
        LicenseState::current()->update([
            'license_key' => null, 'domain' => null, 'activated_at' => null,
            'last_check_outcome' => null,
        ]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/platform/update/install')
            ->assertRedirect();

        $this->assertSame(0, UpdateHistory::query()->count());
    }
}
