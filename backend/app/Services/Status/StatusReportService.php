<?php

namespace App\Services\Status;

use App\Models\StatusService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Turns raw StatusObservation rows into the numbers/bars the status page
 * actually shows (M14) — every percentage and every bar segment traces
 * back to a real observation. No period is ever backfilled as green.
 */
class StatusReportService
{
    private const HISTORY_DAYS = 90;

    /**
     * @return array{status: 'operational'|'degraded'|'outage', label: string, checked_at: ?string}
     */
    public function overallHealth(Collection $services): array
    {
        $latest = $services->map(fn (StatusService $service) => $this->currentStatus($service));

        $checkedAt = $services
            ->flatMap(fn (StatusService $service) => $service->observations->pluck('checked_at'))
            ->filter()
            ->sort()
            ->last();

        if ($latest->isEmpty()) {
            return ['status' => 'operational', 'label' => 'All systems operational', 'checked_at' => $checkedAt?->toIso8601String()];
        }

        $status = match (true) {
            $latest->contains('outage') => 'outage',
            $latest->contains('degraded') => 'degraded',
            default => 'operational',
        };

        $label = match ($status) {
            'outage' => 'Major service disruption',
            'degraded' => 'Partial service disruption',
            default => 'All systems operational',
        };

        return ['status' => $status, 'label' => $label, 'checked_at' => $checkedAt?->toIso8601String()];
    }

    /**
     * The most recent observation for a service, or "degraded" when the
     * last check is stale enough that we can no longer vouch for it —
     * an old green reading is worse than an honest "we don't know".
     */
    public function currentStatus(StatusService $service): string
    {
        $latest = $service->observations->sortByDesc('checked_at')->first();

        if (! $latest) {
            return 'degraded';
        }

        // diffInMinutes() returns a signed value (negative for a past
        // $checked_at) — abs() here for the same reason it's needed in
        // HealthCheckService::scheduler(): without it, a stale reading
        // can never actually trip this check.
        if (abs(now()->diffInMinutes($latest->checked_at)) > 15) {
            return 'degraded';
        }

        return $latest->status;
    }

    /**
     * @return array{percentage: float|null, checked_minutes: int, total_minutes: int, monitoring_started: bool}
     */
    public function uptime(StatusService $service, int $days): array
    {
        $since = now()->subDays($days);
        $monitoringStart = $service->monitoring_started_on
            ? Carbon::parse($service->monitoring_started_on)
            : $service->created_at;

        $windowStart = $monitoringStart->greaterThan($since) ? $monitoringStart : $since;
        $totalMinutes = max(0, (int) $windowStart->diffInMinutes(now()));

        $observations = $service->observations
            ->filter(fn ($o) => $o->checked_at->greaterThanOrEqualTo($windowStart));

        if ($observations->isEmpty()) {
            return [
                'percentage' => null,
                'checked_minutes' => 0,
                'total_minutes' => $totalMinutes,
                'monitoring_started' => $monitoringStart->greaterThan($since),
            ];
        }

        $healthy = $observations->whereIn('status', ['operational'])->count();
        $percentage = round(($healthy / $observations->count()) * 100, 3);

        return [
            'percentage' => $percentage,
            'checked_minutes' => $observations->count(),
            'total_minutes' => $observations->count(),
            'monitoring_started' => $monitoringStart->greaterThan($since),
        ];
    }

    /**
     * One entry per day for the last `HISTORY_DAYS` — the visual bar
     * strip. `not_launched` means the service didn't exist yet that day
     * (rendered as an empty outline); `no_data` means it existed but
     * nothing was recorded (rendered as flat grey, never green).
     *
     * @return array<int, array{date: string, status: string}>
     */
    public function history(StatusService $service): array
    {
        $monitoringStart = ($service->monitoring_started_on ?? $service->created_at)->startOfDay();
        $byDay = $service->observations
            ->groupBy(fn ($o) => $o->checked_at->format('Y-m-d'));

        $days = [];

        for ($i = self::HISTORY_DAYS - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->startOfDay();
            $key = $date->format('Y-m-d');

            if ($date->lessThan($monitoringStart)) {
                $days[] = ['date' => $key, 'status' => 'not_launched'];

                continue;
            }

            $dayObservations = $byDay->get($key);

            if (! $dayObservations || $dayObservations->isEmpty()) {
                $days[] = ['date' => $key, 'status' => 'no_data'];

                continue;
            }

            $status = match (true) {
                $dayObservations->contains('status', 'outage') => 'outage',
                $dayObservations->contains('status', 'degraded') => 'degraded',
                default => 'operational',
            };

            $days[] = ['date' => $key, 'status' => $status];
        }

        return $days;
    }
}
