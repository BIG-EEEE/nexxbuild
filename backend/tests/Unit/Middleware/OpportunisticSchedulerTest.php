<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\OpportunisticScheduler;
use App\Models\InstallationState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * A self-healing fallback for hosts where cron never invokes
 * `schedule:run` at all (a real production incident this session) — every
 * test here asserts the actual gating behaviour, not just that the class
 * exists.
 */
class OpportunisticSchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_runs_the_scheduler_when_installed_and_no_recent_run(): void
    {
        Artisan::shouldReceive('call')->once()->with('schedule:run');

        (new OpportunisticScheduler)->terminate(Request::create('/'), new Response);
    }

    public function test_it_sets_a_lock_so_a_second_request_in_the_same_window_does_not_run_again(): void
    {
        Artisan::shouldReceive('call')->once()->with('schedule:run');

        $middleware = new OpportunisticScheduler;
        $middleware->terminate(Request::create('/'), new Response);
        $middleware->terminate(Request::create('/'), new Response);
    }

    public function test_it_does_nothing_when_the_app_is_not_installed(): void
    {
        InstallationState::query()->delete();

        Artisan::shouldReceive('call')->never();

        (new OpportunisticScheduler)->terminate(Request::create('/'), new Response);
    }

    public function test_a_failure_inside_schedule_run_is_caught_and_logged_not_thrown(): void
    {
        Artisan::shouldReceive('call')->once()->with('schedule:run')->andThrow(new \RuntimeException('boom'));
        Log::shouldReceive('warning')->once();

        (new OpportunisticScheduler)->terminate(Request::create('/'), new Response);

        // Mockery's own expectation verification (Log::shouldReceive(...)
        // ->once() above) is the real assertion here — reaching this line
        // at all proves the exception never propagated out of terminate().
        $this->addToAssertionCount(1);
    }

    public function test_handle_passes_the_request_through_unchanged(): void
    {
        $request = Request::create('/');
        $response = new Response('ok');

        $result = (new OpportunisticScheduler)->handle($request, fn () => $response);

        $this->assertSame($response, $result);
    }

    /**
     * HealthCheckService's honest cron-vs-fallback attribution (see
     * HealthCheckServiceTest) depends entirely on this timestamp actually
     * being recorded whenever this class is the one invoking
     * schedule:run — without it, a fallback-produced heartbeat would be
     * indistinguishable from a real cron one.
     */
    public function test_it_records_when_it_triggered_schedule_run(): void
    {
        Artisan::shouldReceive('call')->once()->with('schedule:run');

        (new OpportunisticScheduler)->terminate(Request::create('/'), new Response);

        $this->assertNotNull(Cache::get(OpportunisticScheduler::TRIGGER_KEY));
    }

    protected function tearDown(): void
    {
        Cache::forget('scheduler:opportunistic:lock');
        Cache::forget(OpportunisticScheduler::TRIGGER_KEY);

        parent::tearDown();
    }
}
