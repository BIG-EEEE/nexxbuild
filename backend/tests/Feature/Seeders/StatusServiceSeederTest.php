<?php

namespace Tests\Feature\Seeders;

use App\Models\StatusService;
use Database\Seeders\StatusServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Regression coverage for a real bug: the /status page (model, heartbeat
 * cron, incident admin, public page) was fully built but nothing ever
 * created the initial StatusService rows, so the page rendered genuinely
 * empty on every install. Fixed by adding StatusServiceSeeder to
 * DatabaseSeeder and the installer's seed step.
 */
class StatusServiceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fresh_seed_produces_public_monitored_services(): void
    {
        Artisan::call('db:seed');

        $this->assertGreaterThan(0, StatusService::query()->public()->count());

        $this->get('/status')->assertInertia(
            fn (Assert $page) => $page->where('services', fn ($services) => count($services) > 0)
        );
    }

    public function test_seeded_services_carry_a_health_check_internal_key(): void
    {
        Artisan::call('db:seed', ['--class' => StatusServiceSeeder::class]);

        $this->assertTrue(
            StatusService::query()->whereNotNull('internal_key')->exists(),
            'Seeded services must map to a HealthCheckService key so status:heartbeat records real observations.',
        );
    }

    public function test_the_seeder_is_idempotent(): void
    {
        Artisan::call('db:seed', ['--class' => StatusServiceSeeder::class]);
        $countAfterFirstRun = StatusService::query()->count();

        Artisan::call('db:seed', ['--class' => StatusServiceSeeder::class]);

        $this->assertSame($countAfterFirstRun, StatusService::query()->count());
    }
}
