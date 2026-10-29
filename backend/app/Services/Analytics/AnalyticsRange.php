<?php

namespace App\Services\Analytics;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Resolves the Analytics workspace's date-range selector (M12 §2) into
 * concrete start/end bounds plus the equivalent immediately-preceding
 * period, so every section can show a genuine period-over-period change
 * instead of a made-up percentage. Custom ranges are clamped to the
 * request's own start/end so a "previous period" of the same length is
 * always well-defined.
 */
final class AnalyticsRange
{
    public const KEYS = ['today', '7d', '30d', 'this_month', 'last_month', 'this_quarter', 'this_year', 'custom'];

    private function __construct(
        public readonly string $key,
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly Carbon $previousStart,
        public readonly Carbon $previousEnd,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $key = $request->string('range')->toString();
        $key = in_array($key, self::KEYS, true) ? $key : '30d';

        [$start, $end] = match ($key) {
            'today' => [Carbon::today(), Carbon::today()->endOfDay()],
            '7d' => [Carbon::today()->subDays(6), Carbon::today()->endOfDay()],
            '30d' => [Carbon::today()->subDays(29), Carbon::today()->endOfDay()],
            'this_month' => [Carbon::today()->startOfMonth(), Carbon::today()->endOfDay()],
            'last_month' => [
                Carbon::today()->subMonthNoOverflow()->startOfMonth(),
                Carbon::today()->subMonthNoOverflow()->endOfMonth(),
            ],
            'this_quarter' => [Carbon::today()->startOfQuarter(), Carbon::today()->endOfDay()],
            'this_year' => [Carbon::today()->startOfYear(), Carbon::today()->endOfDay()],
            'custom' => self::customBounds($request),
        };

        $days = $start->diffInDays($end) + 1;
        $previousEnd = $start->clone()->subDay()->endOfDay();
        $previousStart = $previousEnd->clone()->subDays($days - 1)->startOfDay();

        return new self($key, $start->startOfDay(), $end, $previousStart, $previousEnd);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function customBounds(Request $request): array
    {
        $from = $request->date('from') ?? Carbon::today()->subDays(29);
        $to = $request->date('to') ?? Carbon::today();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        return [Carbon::instance($from), Carbon::instance($to)->endOfDay()];
    }
}
