<?php

namespace Database\Seeders;

use App\Models\StatusService;
use Illuminate\Database\Seeder;

/**
 * The /status page has always been fully built (model, heartbeat cron,
 * incident admin, public page) but nothing ever created the initial
 * `StatusService` rows — the page was legitimately empty on every install
 * because there was no service to observe. `internal_key` matches a
 * HealthCheckService check so `status:heartbeat` starts recording real
 * observations immediately. Only the checks meaningful to a visitor are
 * public here — payment providers and optional integrations (Google
 * OAuth, reCAPTCHA, analytics) stay off the public page.
 */
class StatusServiceSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['name' => 'Website', 'slug' => 'website', 'internal_key' => 'application', 'description' => 'Public site availability.', 'sort_order' => 1],
            ['name' => 'Database', 'slug' => 'database', 'internal_key' => 'database', 'description' => 'Core data storage.', 'sort_order' => 2],
            ['name' => 'File Storage', 'slug' => 'file-storage', 'internal_key' => 'storage', 'description' => 'Media and file uploads.', 'sort_order' => 3],
            ['name' => 'Email', 'slug' => 'email', 'internal_key' => 'email', 'description' => 'Outbound email delivery.', 'sort_order' => 4],
            ['name' => 'Background Jobs', 'slug' => 'background-jobs', 'internal_key' => 'queue', 'description' => 'Queued task processing.', 'sort_order' => 5],
            ['name' => 'Scheduler', 'slug' => 'scheduler', 'internal_key' => 'scheduler', 'description' => 'Scheduled maintenance tasks.', 'sort_order' => 6],
            ['name' => 'Search', 'slug' => 'search', 'internal_key' => 'search', 'description' => 'Site search.', 'sort_order' => 7],
        ];

        foreach ($defaults as $service) {
            StatusService::query()->firstOrCreate(
                ['internal_key' => $service['internal_key']],
                [...$service, 'is_public' => true, 'monitoring_started_on' => now()->toDateString()],
            );
        }
    }
}
