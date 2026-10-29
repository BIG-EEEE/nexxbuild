<?php

namespace Tests\Unit\Console;

use App\Models\LicenseState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ValidateLicenseCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_is_a_no_op_when_no_license_is_activated(): void
    {
        $this->artisan('license:validate')->assertSuccessful();
    }

    public function test_it_never_fails_the_command_on_a_network_outage(): void
    {
        Config::set('licensing.platform_url', 'https://licensing.test/api/v1');
        LicenseState::current()->update([
            'license_key' => 'KMD-TEST-TEST-TEST-TEST',
            'domain' => 'example.test',
            'activated_at' => now(),
        ]);

        Http::fake(function () {
            throw new ConnectionException('Timed out.');
        });

        // A scheduler-invoked command must never throw on a temporary
        // outage — that would make a network blip look like a crashed
        // scheduled task on the Status admin page (M15 §Phase 9).
        $this->artisan('license:validate')->assertSuccessful();
    }
}
