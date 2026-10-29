<?php

namespace Tests\Feature\Console;

use App\Models\LicenseState;
use App\Models\UpdateCheckState;
use App\Models\UpdateHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckForUpdatesCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_checks_for_updates_and_updates_the_cached_state(): void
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

        Http::fake(['*/update/check*' => Http::response([
            'success' => true,
            'data' => ['new_version' => '9.9.9', 'update_available' => true, 'package' => 'https://hub.example/download'],
        ], 200)]);

        $this->artisan('updates:check')->assertSuccessful();

        $this->assertTrue(UpdateCheckState::current()->update_available);
        $this->assertSame('9.9.9', UpdateCheckState::current()->latest_available_version);
    }

    public function test_it_never_installs_anything_it_only_checks(): void
    {
        LicenseState::current()->update([
            'license_key' => 'TEST-LICENSE-KEY',
            'domain' => 'localhost',
            'activated_at' => now(),
            'status' => 'active',
            'last_check_outcome' => 'valid',
        ]);

        Http::fake(['*/update/check*' => Http::response([
            'success' => true,
            'data' => ['new_version' => '9.9.9', 'update_available' => true, 'package' => 'https://hub.example/download'],
        ], 200)]);

        $this->artisan('updates:check')->assertSuccessful();

        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertSame(0, UpdateHistory::query()->count());
    }
}
