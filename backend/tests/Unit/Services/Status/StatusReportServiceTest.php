<?php

namespace Tests\Unit\Services\Status;

use App\Models\StatusObservation;
use App\Models\StatusService;
use App\Services\Status\StatusReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_status_reflects_a_fresh_observation(): void
    {
        $service = StatusService::factory()->create();
        StatusObservation::factory()->for($service, 'service')->create([
            'status' => 'operational',
            'checked_at' => now(),
        ]);

        $status = app(StatusReportService::class)->currentStatus($service->fresh(['observations']));

        $this->assertSame('operational', $status);
    }

    /**
     * Regression test: diffInMinutes() returns a signed value for a past
     * timestamp, so a naive `> 15` check never actually trips — this made
     * a genuinely stale observation read as permanently trustworthy.
     */
    public function test_current_status_degrades_for_a_stale_observation(): void
    {
        $service = StatusService::factory()->create();
        StatusObservation::factory()->for($service, 'service')->create([
            'status' => 'operational',
            'checked_at' => now()->subMinutes(30),
        ]);

        $status = app(StatusReportService::class)->currentStatus($service->fresh(['observations']));

        $this->assertSame('degraded', $status);
    }
}
