<?php

namespace Tests\Unit\Services\Status;

use App\Http\Middleware\OpportunisticScheduler;
use App\Services\Status\HealthCheckService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HealthCheckServiceTest extends TestCase
{
    public function test_scheduler_reports_degraded_when_never_recorded(): void
    {
        Cache::forget('status:scheduler:last-ran-at');

        $result = app(HealthCheckService::class)->scheduler();

        $this->assertSame('degraded', $result['status']);
    }

    public function test_scheduler_reports_operational_for_a_recent_run(): void
    {
        Cache::put('status:scheduler:last-ran-at', now()->toIso8601String());

        $result = app(HealthCheckService::class)->scheduler();

        $this->assertSame('operational', $result['status']);
    }

    public function test_scheduler_reports_outage_for_a_stale_run(): void
    {
        Cache::put('status:scheduler:last-ran-at', now()->subMinutes(30)->toIso8601String());

        $result = app(HealthCheckService::class)->scheduler();

        $this->assertSame('outage', $result['status']);
    }

    /**
     * A corrupted or stale-format cache entry (e.g. an object that no
     * longer unserializes cleanly after a deploy) must degrade the check
     * gracefully rather than crash the request calling it — this is
     * exactly what happened live: a leftover cache value came back as a
     * non-DateTimeInterface and diffInMinutes() threw a TypeError.
     */
    public function test_scheduler_reports_degraded_for_a_non_date_cache_value(): void
    {
        Cache::put('status:scheduler:last-ran-at', 'not-a-date');

        $result = app(HealthCheckService::class)->scheduler();

        $this->assertSame('degraded', $result['status']);
    }

    /**
     * Regression test for a real production bug: storing a raw Carbon
     * object in the 'database' cache driver came back as
     * __PHP_Incomplete_Class on read (unserialize() couldn't resolve the
     * class), so the scheduler read as permanently "degraded" even right
     * after a genuine status:heartbeat run. The write path now stores an
     * ISO string, but the read path must also survive a non-string value
     * (a leftover object from before the fix, or any other corruption)
     * without crashing.
     */
    public function test_scheduler_reports_degraded_for_a_non_string_cache_value(): void
    {
        Cache::put('status:scheduler:last-ran-at', now());

        $result = app(HealthCheckService::class)->scheduler();

        $this->assertSame('degraded', $result['status']);
    }

    public function test_scheduler_diagnostics_reports_no_heartbeat_when_never_recorded(): void
    {
        Cache::forget('status:scheduler:last-ran-at');

        $result = app(HealthCheckService::class)->schedulerDiagnostics();

        $this->assertSame('degraded', $result['status']);
        $this->assertNull($result['last_heartbeat_at']);
        $this->assertNull($result['observed_interval_minutes']);
        $this->assertSame(5, $result['expected_interval_minutes']);
    }

    public function test_scheduler_diagnostics_reports_observed_gap_for_a_recorded_run(): void
    {
        Cache::put('status:scheduler:last-ran-at', now()->subMinutes(3)->toIso8601String());

        $result = app(HealthCheckService::class)->schedulerDiagnostics();

        $this->assertSame('operational', $result['status']);
        $this->assertNotNull($result['last_heartbeat_at']);
        $this->assertSame(3, $result['observed_interval_minutes']);
    }

    /**
     * These fields describe the actual running process, not a stored or
     * configurable value — they must always be non-empty regardless of
     * scheduler health, since a Super Admin debugging a stale scheduler
     * still needs to know which PHP binary and artisan path the app itself
     * is running under.
     */
    public function test_scheduler_diagnostics_always_reports_php_and_path_facts(): void
    {
        $result = app(HealthCheckService::class)->schedulerDiagnostics();

        $this->assertSame(PHP_BINARY, $result['php_binary']);
        $this->assertSame(base_path('artisan'), $result['artisan_path']);
        $this->assertSame(config('app.env'), $result['environment']);
    }

    public function test_scheduler_diagnostics_reports_the_next_scheduled_task(): void
    {
        $result = app(HealthCheckService::class)->schedulerDiagnostics();

        $this->assertNotNull($result['next_scheduled_task']);
        $this->assertArrayHasKey('command', $result['next_scheduled_task']);
        $this->assertArrayHasKey('expression', $result['next_scheduled_task']);
        $this->assertArrayHasKey('next_run_at', $result['next_scheduled_task']);
    }

    public function test_scheduler_source_is_not_observed_when_never_recorded(): void
    {
        Cache::forget('status:scheduler:last-ran-at');
        Cache::forget(OpportunisticScheduler::TRIGGER_KEY);

        $result = app(HealthCheckService::class)->schedulerDiagnostics();

        $this->assertSame('not_observed', $result['source']);
    }

    /**
     * The core honesty guarantee: a heartbeat that only exists because the
     * web-traffic fallback just fired must never be reported as evidence
     * native cron is working.
     */
    public function test_scheduler_source_is_fallback_only_when_the_fallback_just_fired(): void
    {
        $now = now();
        Cache::put('status:scheduler:last-ran-at', $now->toIso8601String());
        Cache::put(OpportunisticScheduler::TRIGGER_KEY, $now->toIso8601String(), 3600);

        $result = app(HealthCheckService::class)->schedulerDiagnostics();

        $this->assertSame('fallback_only', $result['source']);
        $this->assertStringContainsString('web-traffic fallback', $result['source_note']);
    }

    public function test_scheduler_source_is_native_cron_confirmed_when_no_fallback_trigger_coincides(): void
    {
        Cache::put('status:scheduler:last-ran-at', now()->toIso8601String());
        Cache::forget(OpportunisticScheduler::TRIGGER_KEY);

        $result = app(HealthCheckService::class)->schedulerDiagnostics();

        $this->assertSame('native_cron_confirmed', $result['source']);
    }

    /**
     * A stale fallback trigger from an hour ago must not be mistaken for
     * "this heartbeat came from the fallback" — only a coincident trigger
     * (within the same short window) counts as evidence.
     */
    public function test_scheduler_source_is_native_cron_confirmed_when_the_fallback_trigger_is_stale(): void
    {
        Cache::put('status:scheduler:last-ran-at', now()->toIso8601String());
        Cache::put(
            OpportunisticScheduler::TRIGGER_KEY,
            now()->subHour()->toIso8601String(),
            3600,
        );

        $result = app(HealthCheckService::class)->schedulerDiagnostics();

        $this->assertSame('native_cron_confirmed', $result['source']);
    }
}
