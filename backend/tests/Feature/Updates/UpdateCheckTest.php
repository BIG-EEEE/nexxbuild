<?php

namespace Tests\Feature\Updates;

use App\Models\LicenseState;
use App\Models\UpdateCheckState;
use App\Services\Updates\UpdateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UpdateCheckTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_no_update_available_when_versions_are_equal(): void
    {
        $this->activateValidLicense();
        config(['app.version' => '1.0.0']);

        Http::fake(['*/update/check*' => Http::response([
            'success' => true,
            'data' => ['new_version' => '1.0.0', 'update_available' => false, 'package' => null],
        ], 200)]);

        $result = app(UpdateService::class)->checkForUpdate();

        $this->assertTrue($result['ok']);
        $this->assertFalse($result['updateAvailable']);
        $this->assertFalse(UpdateCheckState::current()->update_available);
    }

    public function test_no_update_available_when_manifest_version_is_lower(): void
    {
        $this->activateValidLicense();
        config(['app.version' => '2.0.0']);

        Http::fake(['*/update/check*' => Http::response([
            'success' => true,
            'data' => ['new_version' => '1.5.0', 'update_available' => true, 'package' => 'https://hub.example/download'],
        ], 200)]);

        $result = app(UpdateService::class)->checkForUpdate();

        // The manifest claims update_available, but this installation's
        // own numeric version comparison overrides it -- never trusted
        // blindly, per the milestone's explicit requirement.
        $this->assertFalse($result['updateAvailable']);
    }

    public function test_an_update_is_available_when_the_manifest_version_is_higher(): void
    {
        $this->activateValidLicense();
        config(['app.version' => '1.0.0']);

        Http::fake(['*/update/check*' => Http::response([
            'success' => true,
            'data' => ['new_version' => '1.1.0', 'update_available' => true, 'package' => 'https://hub.example/download'],
        ], 200)]);

        $result = app(UpdateService::class)->checkForUpdate();

        $this->assertTrue($result['updateAvailable']);
        $this->assertSame('1.1.0', UpdateCheckState::current()->latest_available_version);
    }

    public function test_a_timeout_is_treated_as_unreachable_not_as_no_update(): void
    {
        $this->activateValidLicense();

        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $result = app(UpdateService::class)->checkForUpdate();

        $this->assertFalse($result['ok']);
        $this->assertTrue($result['unreachable']);
        $this->assertSame('unreachable', UpdateCheckState::current()->last_check_outcome);
    }

    public function test_an_invalid_license_blocks_the_update_check(): void
    {
        LicenseState::current()->update([
            'license_key' => null, 'domain' => null, 'activated_at' => null,
            'last_check_outcome' => null,
        ]);

        $result = app(UpdateService::class)->checkForUpdate();

        $this->assertFalse($result['ok']);
        $this->assertFalse($result['unreachable']);
    }

    public function test_a_wrong_product_or_channel_failure_from_the_manifest_is_surfaced_as_a_failure(): void
    {
        $this->activateValidLicense();

        Http::fake(['*/update/check*' => Http::response([
            'success' => false,
            'error' => ['code' => 'product_mismatch', 'message' => 'This license is not valid for the requested product.'],
        ], 422)]);

        $result = app(UpdateService::class)->checkForUpdate();

        $this->assertFalse($result['ok']);
        $this->assertFalse($result['unreachable']);
        $this->assertSame('This license is not valid for the requested product.', $result['message']);
    }
}
