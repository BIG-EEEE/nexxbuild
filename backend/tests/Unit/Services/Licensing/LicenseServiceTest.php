<?php

namespace Tests\Unit\Services\Licensing;

use App\Models\LicenseState;
use App\Services\Licensing\LicenseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LicenseServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('licensing.platform_url', 'https://licensing.test/api/v1');
        Config::set('licensing.product_slug', 'kmd-agency');

        // The base TestCase now activates a valid test license by default
        // (M17.1, so the other 600+ tests aren't blocked by
        // EnsureLicenseIsActive) — this entire class is specifically
        // about the licensing subsystem itself, so it starts every test
        // from the same blank state a genuinely fresh install would have.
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

    public function test_activating_a_valid_license_hydrates_state_from_the_real_validate_response(): void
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
                    'valid' => true,
                    'code' => null,
                    'message' => null,
                    'type' => 'agency',
                    'status' => 'active',
                    'expires_at' => '2027-01-01T00:00:00+00:00',
                    'support_expires_at' => '2027-01-01T00:00:00+00:00',
                    'support_expired' => false,
                    'activations_used' => 1,
                    'activations_limit' => 5,
                ],
                'error' => null,
            ], 200),
        ]);

        $result = app(LicenseService::class)->activate('KMD-TEST-TEST-TEST-TEST');

        $this->assertTrue($result['ok']);

        $state = LicenseState::current();
        $this->assertTrue($state->isActivated());
        $this->assertSame('active', $state->status);
        $this->assertSame('agency', $state->type);
        $this->assertSame(1, $state->activations_used);
        $this->assertSame(5, $state->activations_limit);
        $this->assertTrue($state->isCurrentlyValid());
    }

    public function test_activation_rejected_by_the_platform_is_not_persisted(): void
    {
        Http::fake([
            '*/licenses/activate' => Http::response([
                'success' => false,
                'data' => null,
                'error' => ['code' => 'activation_limit_reached', 'message' => 'This license has reached its activation limit.'],
            ], 422),
        ]);

        $result = app(LicenseService::class)->activate('KMD-FULL-FULL-FULL-FULL');

        $this->assertFalse($result['ok']);
        $this->assertSame('This license has reached its activation limit.', $result['message']);
        $this->assertFalse(LicenseState::current()->isActivated());
    }

    public function test_activation_network_failure_is_reported_distinctly_and_nothing_is_persisted(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Could not resolve host.');
        });

        $result = app(LicenseService::class)->activate('KMD-TEST-TEST-TEST-TEST');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Could not reach', $result['message']);
        $this->assertFalse(LicenseState::current()->isActivated());
    }

    public function test_refresh_on_an_unreachable_server_preserves_the_last_known_good_state(): void
    {
        $state = LicenseState::current();
        $state->update([
            'license_key' => 'KMD-TEST-TEST-TEST-TEST',
            'domain' => 'example.test',
            'status' => 'active',
            'type' => 'agency',
            'activated_at' => now()->subDays(3),
            'last_validated_at' => now()->subHours(6),
            'last_checked_at' => now()->subHours(6),
            'last_check_outcome' => 'valid',
        ]);

        Http::fake(function () {
            throw new ConnectionException('Timed out.');
        });

        $result = app(LicenseService::class)->refresh();

        $this->assertFalse($result['ok']);
        $this->assertTrue($result['unreachable']);

        $state->refresh();
        // The cached "it was valid as of the last real check" fact must
        // survive an unreachable server — this is the whole point of
        // caching at all (M15 §Phase 9).
        $this->assertSame('active', $state->status);
        $this->assertSame('unreachable', $state->last_check_outcome);
    }

    public function test_refresh_reflects_a_genuinely_expired_license(): void
    {
        $state = LicenseState::current();
        $state->update([
            'license_key' => 'KMD-TEST-TEST-TEST-TEST',
            'domain' => 'example.test',
            'status' => 'active',
            'activated_at' => now()->subYear(),
            'last_check_outcome' => 'valid',
        ]);

        Http::fake([
            '*/licenses/validate' => Http::response([
                'success' => true,
                'data' => [
                    'valid' => false,
                    'code' => 'license_expired',
                    'message' => 'This license has expired.',
                    'type' => null,
                    'status' => null,
                    'expires_at' => null,
                    'support_expires_at' => null,
                    'support_expired' => false,
                    'activations_used' => null,
                    'activations_limit' => null,
                ],
                'error' => null,
            ], 200),
        ]);

        $result = app(LicenseService::class)->refresh();

        $this->assertFalse($result['ok']);
        $state->refresh();
        $this->assertSame('expired', $state->status);
        $this->assertSame('invalid', $state->last_check_outcome);
        $this->assertFalse($state->isCurrentlyValid());
    }

    public function test_deactivating_clears_local_state_after_a_successful_remote_deactivation(): void
    {
        $state = LicenseState::current();
        $state->update([
            'license_key' => 'KMD-TEST-TEST-TEST-TEST',
            'domain' => 'example.test',
            'status' => 'active',
            'activated_at' => now(),
            'last_check_outcome' => 'valid',
        ]);

        Http::fake([
            '*/licenses/deactivate' => Http::response([
                'success' => true,
                'data' => ['domain' => 'example.test', 'deactivated' => true],
                'error' => null,
            ], 200),
        ]);

        $result = app(LicenseService::class)->deactivate();

        $this->assertTrue($result['ok']);
        $this->assertFalse(LicenseState::current()->isActivated());
        $this->assertNull(LicenseState::current()->license_key);
    }

    public function test_the_installation_identity_is_stable_across_calls(): void
    {
        $first = app(LicenseService::class)->installationIdentity();
        $second = app(LicenseService::class)->installationIdentity();

        $this->assertSame($first, $second);
        $this->assertNotEmpty($first);
    }

    public function test_activation_is_refused_when_the_platform_url_is_not_configured(): void
    {
        Config::set('licensing.platform_url', null);

        $result = app(LicenseService::class)->activate('KMD-TEST-TEST-TEST-TEST');

        $this->assertFalse($result['ok']);
        $this->assertFalse(LicenseState::current()->isActivated());
    }
}
