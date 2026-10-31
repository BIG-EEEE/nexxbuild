<?php

namespace App\Console\Commands;

use App\Models\StatusObservation;
use App\Models\StatusService;
use App\Services\Status\HealthCheckService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * The M14 heartbeat — runs HealthCheckService for every StatusService that
 * has a matching `internal_key`, records one real StatusObservation each,
 * and stamps the "scheduler is alive" cache key that the scheduler check
 * itself reads. Scheduled every 5 minutes in routes/console.php.
 */
class RecordStatusHeartbeat extends Command
{
    protected $signature = 'status:heartbeat';

    protected $description = 'Record a health observation for every monitored service.';

    public function handle(HealthCheckService $healthChecks): int
    {
        $results = $healthChecks->runAll();

        $services = StatusService::query()->whereNotNull('internal_key')->get();

        foreach ($services as $service) {
            $result = $results[$service->internal_key] ?? null;

            if (! $result) {
                continue;
            }

            StatusObservation::create([
                'status_service_id' => $service->id,
                'status' => $result['status'],
                'note' => $result['note'],
                'checked_at' => now(),
            ]);
        }

        // Proof the scheduler itself is running — read by
        // HealthCheckService::scheduler() rather than trusted blindly.
        // Stored as an ISO string, not a raw Carbon object — see the
        // comment in HealthCheckService::scheduler() for why.
        Cache::put('status:scheduler:last-ran-at', now()->toIso8601String(), now()->addHours(6));

        $this->info(sprintf('Recorded %d observation(s).', $services->count()));

        return self::SUCCESS;
    }
}
