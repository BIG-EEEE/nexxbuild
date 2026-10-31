<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Services\Analytics\AnalyticsRange;
use App\Services\Analytics\AnalyticsService;
use App\Support\Csv;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The M12 Analytics workspace — a deeper, drill-down complement to the
 * M10 Executive Dashboard, not a replacement for it. Gated on
 * `view-analytics` (Super Admin + Admin, the same boundary Admin already
 * crosses in the Orders/Products workspaces).
 */
class AnalyticsController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('view-analytics'), 403);

        $range = AnalyticsRange::fromRequest($request);

        return Inertia::render('Portal/Admin/Analytics/Index', [
            'analytics' => (new AnalyticsService($range))->summary(),
            'filters' => [
                'range' => $range->key,
                'from' => $request->query('from'),
                'to' => $request->query('to'),
            ],
        ]);
    }

    /**
     * A revenue-summary export for the currently selected range (M12
     * §3) — same `view-analytics` gate as the page itself.
     */
    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('view-analytics'), 403);

        $range = AnalyticsRange::fromRequest($request);
        $revenue = (new AnalyticsService($range))->revenue();

        return Csv::download(
            'revenue-summary-'.$range->start->toDateString().'-to-'.$range->end->toDateString().'.csv',
            ['Currency', 'Paid', 'Pending', 'Failed', 'Refunded', 'Order count'],
            collect($revenue)->map(fn (array $row) => [
                $row['currency'],
                $row['paid'],
                $row['pending'],
                $row['failed'],
                $row['refunded'],
                $row['order_count'],
            ]),
        );
    }
}
