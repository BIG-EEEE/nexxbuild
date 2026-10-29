<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\LicenseState;
use App\Models\PlatformOperationsSetting;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Portal\PortalTestCase;

class LicenseControllerTest extends PortalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('licensing.platform_url', 'https://licensing.test/api/v1');
        Config::set('licensing.product_slug', 'kmd-agency');
    }

    protected function tearDown(): void
    {
        Config::set('demo.enabled', false);

        parent::tearDown();
    }

    public function test_a_super_admin_can_view_the_license_page_with_no_secrets_leaked(): void
    {
        // The base TestCase now activates a valid test license by default
        // (M17.1, so the other 600+ tests aren't blocked by
        // EnsureLicenseIsActive) — this test is specifically about the
        // not-yet-activated state, so it starts from a clean slate.
        LicenseState::current()->update([
            'license_key' => null,
            'domain' => null,
            'activated_at' => null,
            'status' => null,
            'last_validated_at' => null,
            'last_checked_at' => null,
            'last_check_outcome' => null,
        ]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/license')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Platform/License')
                ->has('installationId')
                ->where('license.is_activated', false)
                // The whole config file is app-side only — confirm the
                // props never carry more than the specific, safe values
                // the controller explicitly selects.
                ->missing('licensing')
                ->missing('platform_url'));
    }

    public function test_activating_a_license_persists_real_platform_state(): void
    {
        Http::fake([
            '*/licenses/activate' => Http::response([
                'success' => true,
                'data' => ['domain' => 'example.test', 'status' => 'active'],
                'error' => null,
            ], 201),
            '*/licenses/validate' => Http::response([
                'success' => true,
                'data' => [
                    'valid' => true, 'code' => null, 'message' => null,
                    'type' => 'agency', 'status' => 'active',
                    'expires_at' => null, 'support_expires_at' => null, 'support_expired' => false,
                    'activations_used' => 1, 'activations_limit' => 1,
                ],
                'error' => null,
            ], 200),
        ]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/platform/license', ['license_key' => 'KMD-TEST-TEST-TEST-TEST'])
            ->assertRedirect();

        $this->assertTrue(LicenseState::current()->isActivated());
    }

    public function test_a_missing_license_key_fails_validation(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/platform/license', ['license_key' => ''])
            ->assertSessionHasErrors('license_key');
    }

    public function test_refreshing_and_removing_a_license(): void
    {
        LicenseState::current()->update([
            'license_key' => 'KMD-TEST-TEST-TEST-TEST',
            'domain' => 'example.test',
            'status' => 'active',
            'activated_at' => now(),
            'last_check_outcome' => 'valid',
        ]);

        Http::fake([
            '*/licenses/validate' => Http::response([
                'success' => true,
                'data' => ['valid' => true, 'type' => 'agency', 'status' => 'active', 'activations_used' => 1, 'activations_limit' => 1],
                'error' => null,
            ], 200),
        ]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/platform/license/refresh')
            ->assertRedirect();

        Http::fake([
            '*/licenses/deactivate' => Http::response([
                'success' => true,
                'data' => ['domain' => 'example.test', 'deactivated' => true],
                'error' => null,
            ], 200),
        ]);

        $this->actingAs($this->superAdmin())
            ->delete('/portal/admin/platform/license')
            ->assertRedirect();

        $this->assertFalse(LicenseState::current()->isActivated());
    }

    public function test_an_admin_without_manage_settings_cannot_touch_licensing(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/portal/admin/platform/license')->assertForbidden();
        $this->actingAs($admin)->post('/portal/admin/platform/license', ['license_key' => 'X'])->assertForbidden();
        $this->actingAs($admin)->post('/portal/admin/platform/license/refresh')->assertForbidden();
        $this->actingAs($admin)->delete('/portal/admin/platform/license')->assertForbidden();
    }

    public function test_a_developer_cannot_touch_licensing(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/platform/license')
            ->assertForbidden();
    }

    public function test_a_client_cannot_touch_licensing(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/platform/license')
            ->assertForbidden();
    }

    public function test_the_license_key_and_domain_are_masked_in_demo_mode(): void
    {
        Config::set('demo.enabled', true);

        LicenseState::current()->update([
            'license_key' => 'KMD-NBXF-A9AG-XEJ2-RHKF',
            'domain' => 'app.kwesimooredigital.com',
            'status' => 'active',
            'activated_at' => now(),
            'last_check_outcome' => 'valid',
        ]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/license')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Platform/License')
                ->where('demoMode', true)
                ->where('installationId', null)
                ->where('license.license_key', '•••-••••-••••-••••-••••')
                ->where('license.domain', fn ($domain) => $domain !== 'app.kwesimooredigital.com'
                    && ! str_contains($domain, 'kwesimooredigital')
                    && str_contains($domain, '•')));
    }

    /**
     * The license key must never reach the browser in full, even for a
     * real production install (not just demo mode) — same write-only
     * posture as every other credential in this app. Nothing in the
     * frontend actually needs the raw value; it isn't displayed anywhere.
     */
    public function test_the_license_key_is_masked_outside_demo_mode_too(): void
    {
        Config::set('demo.enabled', false);

        LicenseState::current()->update([
            'license_key' => 'KMD-NBXF-A9AG-XEJ2-RHKF',
            'domain' => 'kwesimooredigital.com',
            'status' => 'active',
            'activated_at' => now(),
            'last_check_outcome' => 'valid',
        ]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/license')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('demoMode', false)
                ->where('license.license_key', '•••-••••-••••-••••-••••')
                // Domain is only masked in demo mode — it isn't a secret,
                // an admin needs to see their own real domain.
                ->where('license.domain', 'kwesimooredigital.com'));
    }

    public function test_licensing_actions_are_blocked_in_demo_mode(): void
    {
        Config::set('demo.enabled', true);

        LicenseState::current()->update([
            'license_key' => 'KMD-NBXF-A9AG-XEJ2-RHKF',
            'domain' => 'app.kwesimooredigital.com',
            'status' => 'active',
            'activated_at' => now(),
            'last_check_outcome' => 'valid',
        ]);

        $this->actingAs($this->superAdmin())
            ->delete('/portal/admin/platform/license')
            ->assertSessionHas('error', config('demo.blocked_message'));

        $this->assertTrue(LicenseState::current()->fresh()->isActivated());
    }

    public function test_the_readiness_checklist_reflects_an_activated_license(): void
    {
        LicenseState::current()->update([
            'license_key' => 'KMD-TEST-TEST-TEST-TEST',
            'domain' => 'example.test',
            'status' => 'active',
            'activated_at' => now(),
            'last_validated_at' => now(),
            'last_check_outcome' => 'valid',
        ]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/readiness')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('checklist', function ($checklist) {
                $license = collect($checklist)->firstWhere('key', 'license');

                return $license['status'] === 'pass';
            }));
    }

    /**
     * Config-audit follow-up — update-check interval, license-validation
     * interval, and the media upload limit were previously env-only.
     */
    public function test_the_license_page_reports_current_operations_values_and_whether_they_are_overridden(): void
    {
        Config::set('updates.check_interval_hours', 24);
        Config::set('licensing.validation_interval_hours', 12);
        Config::set('media.max_upload_kb', 51200);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/license')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('operations.updateCheckIntervalHours', 24)
                ->where('operations.licenseValidationIntervalHours', 12)
                ->where('operations.mediaMaxUploadKb', 51200)
                ->where('operations.updateCheckIntervalOverridden', false)
                ->where('operations.licenseValidationIntervalOverridden', false)
                ->where('operations.mediaMaxUploadKbOverridden', false));
    }

    /**
     * Kept comfortably under 100 KB — the CLI environment running this
     * test suite has its own real (often small) upload_max_filesize/
     * post_max_size, and the request's own withValidator() check rejects
     * anything above that real ceiling (proven separately below), so a
     * realistic override value here must respect whatever this
     * environment's actual ini limits are rather than assuming a large
     * production-like ceiling.
     */
    public function test_a_super_admin_can_override_the_operations_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/platform/operations', [
                'update_check_interval_hours' => 6,
                'license_validation_interval_hours' => 8,
                'media_max_upload_kb' => 100,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $settings = PlatformOperationsSetting::current();
        $this->assertSame(6, $settings->update_check_interval_hours);
        $this->assertSame(8, $settings->license_validation_interval_hours);
        $this->assertSame(100, $settings->media_max_upload_kb);
    }

    /**
     * Once saved, the override is what the rest of the app actually sees
     * — this is what makes the setting real rather than cosmetic.
     */
    public function test_a_saved_override_takes_effect_on_the_next_request(): void
    {
        PlatformOperationsSetting::current()->update(['update_check_interval_hours' => 3]);

        // Re-running AppServiceProvider::boot() is what a fresh request
        // does automatically; this test triggers it explicitly to prove
        // the override is really read, not just stored.
        $this->app->register(AppServiceProvider::class, force: true);

        $this->assertSame(3, config('updates.check_interval_hours'));
    }

    public function test_clearing_a_field_resets_it_to_the_server_default(): void
    {
        PlatformOperationsSetting::current()->update(['update_check_interval_hours' => 6]);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/platform/operations', [
                'update_check_interval_hours' => null,
                'license_validation_interval_hours' => 12,
                'media_max_upload_kb' => 100,
            ])
            ->assertRedirect();

        $this->assertNull(PlatformOperationsSetting::current()->fresh()->update_check_interval_hours);
    }

    public function test_a_media_upload_limit_above_the_real_server_ceiling_is_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/platform/operations', [
                'media_max_upload_kb' => 999_999_999,
            ])
            ->assertSessionHasErrors('media_max_upload_kb');

        $this->assertNull(PlatformOperationsSetting::current()->fresh()->media_max_upload_kb);
    }

    public function test_an_admin_without_manage_settings_cannot_update_operations_settings(): void
    {
        $this->actingAs($this->admin())
            ->put('/portal/admin/platform/operations', ['update_check_interval_hours' => 6])
            ->assertForbidden();
    }

    public function test_operations_settings_cannot_be_changed_in_demo_mode(): void
    {
        Config::set('demo.enabled', true);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/platform/operations', ['update_check_interval_hours' => 6])
            ->assertSessionHas('error', config('demo.blocked_message'));

        $this->assertNull(PlatformOperationsSetting::current()->fresh()->update_check_interval_hours);
    }
}
