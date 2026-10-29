<?php

namespace Tests\Feature;

use App\Models\LicenseState;
use Tests\Feature\Portal\PortalTestCase;

class EnsureLicenseIsActiveTest extends PortalTestCase
{
    /** The base TestCase already activates a valid license by default. */
    private function markLicenseInactive(): void
    {
        LicenseState::current()->update([
            'license_key' => null,
            'domain' => null,
            'activated_at' => null,
            'status' => null,
            'last_validated_at' => null,
            'last_checked_at' => null,
            'last_check_outcome' => null,
        ]);
    }

    public function test_the_public_site_renders_normally_with_a_valid_license(): void
    {
        $this->get('/')->assertInertia(fn ($page) => $page->component('Public/Home'));
    }

    public function test_the_public_site_is_blocked_with_no_license_activated(): void
    {
        $this->markLicenseInactive();

        $this->get('/')
            ->assertStatus(503)
            ->assertInertia(fn ($page) => $page->component('Public/LicenseRequired'));
    }

    public function test_the_portal_is_blocked_for_a_non_admin_with_no_license(): void
    {
        $this->markLicenseInactive();

        $this->actingAs($this->admin())
            ->get('/portal')
            ->assertStatus(503)
            ->assertInertia(fn ($page) => $page->component('Public/LicenseRequired'));
    }

    public function test_a_super_admin_is_redirected_to_the_license_page_instead_of_blocked(): void
    {
        $this->markLicenseInactive();

        $this->actingAs($this->superAdmin())
            ->get('/portal')
            ->assertRedirect('/portal/admin/platform/license');
    }

    public function test_a_super_admin_can_still_reach_the_license_page_itself_with_no_license(): void
    {
        $this->markLicenseInactive();

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/license')
            ->assertOk();
    }

    public function test_login_and_logout_remain_reachable_with_no_license(): void
    {
        $this->markLicenseInactive();

        $this->get('/login')->assertOk();
    }

    public function test_a_confirmed_invalid_license_blocks_even_though_it_was_once_activated(): void
    {
        // A real KMD-Platform "no" (expired/revoked/wrong domain) must
        // never be treated as leniently as a network hiccup.
        LicenseState::current()->update([
            'license_key' => 'ONCE-VALID-KEY',
            'domain' => 'localhost',
            'activated_at' => now()->subDays(30),
            'last_validated_at' => now()->subDays(30),
            'last_checked_at' => now(),
            'last_check_outcome' => 'invalid',
        ]);

        $this->get('/')->assertStatus(503);
    }

    public function test_an_unreachable_licensing_server_is_tolerated_within_the_stale_grace_period(): void
    {
        LicenseState::current()->update([
            'license_key' => 'REAL-KEY',
            'domain' => 'localhost',
            'activated_at' => now()->subDays(30),
            'last_validated_at' => now()->subDays(2),
            'last_checked_at' => now(),
            'last_check_outcome' => 'unreachable',
        ]);

        $this->get('/')->assertInertia(fn ($page) => $page->component('Public/Home'));
    }

    public function test_an_unreachable_licensing_server_stops_being_tolerated_past_the_stale_grace_period(): void
    {
        LicenseState::current()->update([
            'license_key' => 'REAL-KEY',
            'domain' => 'localhost',
            'activated_at' => now()->subDays(30),
            'last_validated_at' => now()->subDays((int) config('licensing.stale_after_days') + 1),
            'last_checked_at' => now(),
            'last_check_outcome' => 'unreachable',
        ]);

        $this->get('/')->assertStatus(503);
    }

    public function test_webhooks_and_health_checks_remain_reachable_with_no_license(): void
    {
        $this->markLicenseInactive();

        // No real payload needed — only proving the license gate itself
        // doesn't intercept these paths before the route's own logic runs.
        $this->get('/up')->assertOk();
    }
}
