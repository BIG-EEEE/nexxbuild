<?php

namespace Tests;

use App\Models\InstallationState;
use App\Models\LicenseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /**
     * Every existing test assumes an already-installed platform (M14) —
     * EnsureApplicationIsInstalled would otherwise redirect every request
     * in the other 500+ tests to /install. Installer-specific tests that
     * need the "not installed" state delete this row themselves.
     *
     * Same reasoning extends to licensing (M17.1): EnsureLicenseIsActive
     * would otherwise block every request in every other test the moment
     * that middleware exists, since none of them activate a license
     * themselves. Tests specifically about license enforcement override
     * this state directly rather than going through the installer flow.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::hasTable('installation_states')) {
            InstallationState::query()->firstOrCreate([], [
                'installed_at' => now(),
                'app_version' => '1.0.0',
            ]);
        }

        if (Schema::hasTable('license_states')) {
            LicenseState::current()->update([
                'license_key' => 'TEST-SUITE-LICENSE-KEY',
                'domain' => 'localhost',
                'activated_at' => now(),
                'status' => 'active',
                'last_validated_at' => now(),
                'last_checked_at' => now(),
                'last_check_outcome' => 'valid',
            ]);
        }
    }
}
