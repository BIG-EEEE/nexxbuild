<?php

namespace App\Services\Analytics;

use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\Order;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectMilestone;
use Illuminate\Support\Facades\DB;

/**
 * Every number here comes from a real aggregate query against the actual
 * commerce/CRM/project tables (M12 §1/§16) — nothing is computed by
 * loading raw rows into PHP and reducing them, and nothing is fabricated
 * when a table is empty; an empty result set just produces zeros, which
 * the frontend renders as an honest empty state.
 *
 * Grouped/aggregate queries go through the plain query builder
 * (`DB::table`), not Eloquent — `status`/`payment_status` are cast to
 * backed enums on the models, which both makes PHPStan unable to type an
 * ad-hoc `SUM()`/`COUNT()` alias as a model property, and risks handing
 * back enum instances where a plain string key/value is needed.
 */
class AnalyticsService
{
    public function __construct(private readonly AnalyticsRange $range) {}

    /**
     * Revenue grouped by currency — Paystack orders may be GHS, Stripe
     * orders may be USD, and summing across currencies as one number
     * would misrepresent the actual figures.
     */
    public function revenue(): array
    {
        $current = $this->revenueByCurrency($this->range->start, $this->range->end);
        $previous = $this->revenueByCurrency($this->range->previousStart, $this->range->previousEnd);
        $previousByCurrency = collect($previous)->keyBy('currency');

        return collect($current)->map(function (array $row) use ($previousByCurrency) {
            $prevPaid = (float) ($previousByCurrency->get($row['currency'])['paid'] ?? 0);
            $row['paid_change_pct'] = $prevPaid > 0
                ? round((($row['paid'] - $prevPaid) / $prevPaid) * 100, 1)
                : null;

            return $row;
        })->values()->all();
    }

    private function revenueByCurrency($start, $end): array
    {
        return DB::table('orders')
            ->whereBetween('created_at', [$start, $end])
            ->select('currency')
            ->selectRaw("SUM(CASE WHEN payment_status = 'paid' THEN total ELSE 0 END) as paid")
            ->selectRaw("SUM(CASE WHEN payment_status = 'pending' THEN total ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN payment_status = 'failed' THEN total ELSE 0 END) as failed")
            ->selectRaw("SUM(CASE WHEN payment_status = 'refunded' THEN total ELSE 0 END) as refunded")
            ->selectRaw('COUNT(*) as order_count')
            ->groupBy('currency')
            ->get()
            ->map(fn ($row) => [
                'currency' => $row->currency,
                'paid' => (float) $row->paid,
                'pending' => (float) $row->pending,
                'failed' => (float) $row->failed,
                'refunded' => (float) $row->refunded,
                'order_count' => (int) $row->order_count,
            ])
            ->all();
    }

    public function orders(): array
    {
        $byStatus = DB::table('orders')
            ->whereBetween('created_at', [$this->range->start, $this->range->end])
            ->select('status')->selectRaw('COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        $byPaymentStatus = DB::table('orders')
            ->whereBetween('created_at', [$this->range->start, $this->range->end])
            ->select('payment_status')->selectRaw('COUNT(*) as total')
            ->groupBy('payment_status')->pluck('total', 'payment_status');

        $overTime = DB::table('orders')
            ->whereBetween('created_at', [$this->range->start, $this->range->end])
            ->selectRaw('DATE(created_at) as day')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(fn ($row) => ['day' => $row->day, 'total' => (int) $row->total]);

        $averageByCurrency = DB::table('orders')
            ->whereBetween('created_at', [$this->range->start, $this->range->end])
            ->where('payment_status', PaymentStatus::Paid->value)
            ->select('currency')
            ->selectRaw('AVG(total) as average')
            ->selectRaw('COUNT(*) as paid_count')
            ->groupBy('currency')
            ->get()
            ->map(fn ($row) => [
                'currency' => $row->currency,
                'average' => round((float) $row->average, 2),
                'paid_count' => (int) $row->paid_count,
            ]);

        $byProduct = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$this->range->start, $this->range->end])
            ->select('order_items.product_name')
            ->selectRaw('SUM(order_items.quantity) as units')
            ->selectRaw('SUM(order_items.subtotal) as revenue')
            ->groupBy('order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'product_name' => $row->product_name,
                'units' => (int) $row->units,
                'revenue' => round((float) $row->revenue, 2),
            ]);

        $byCategory = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('product_categories', 'product_categories.id', '=', 'products.product_category_id')
            ->whereBetween('orders.created_at', [$this->range->start, $this->range->end])
            ->select('product_categories.name as category')
            ->selectRaw('SUM(order_items.subtotal) as revenue')
            ->groupBy('product_categories.name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => ['category' => $row->category, 'revenue' => round((float) $row->revenue, 2)]);

        return [
            'total' => DB::table('orders')->whereBetween('created_at', [$this->range->start, $this->range->end])->count(),
            'by_status' => $byStatus,
            'by_payment_status' => $byPaymentStatus,
            'over_time' => $overTime,
            'average_order_value' => $averageByCurrency,
            'by_product' => $byProduct,
            'by_category' => $byCategory,
        ];
    }

    public function products(): array
    {
        $bestSelling = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.payment_status', PaymentStatus::Paid->value)
            ->whereBetween('orders.created_at', [$this->range->start, $this->range->end])
            ->select('order_items.product_id', 'order_items.product_name')
            ->selectRaw('SUM(order_items.quantity) as units_sold')
            ->selectRaw('SUM(order_items.subtotal) as revenue')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('units_sold')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'product_id' => $row->product_id,
                'product_name' => $row->product_name,
                'units_sold' => (int) $row->units_sold,
                'revenue' => round((float) $row->revenue, 2),
            ]);

        // All-time, not range-scoped — this identifies a catalogue gap
        // ("has this ever sold?"), not a period trend.
        $soldProductIds = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.payment_status', PaymentStatus::Paid->value)
            ->whereNotNull('order_items.product_id')
            ->distinct()
            ->pluck('order_items.product_id');

        $zeroSales = Product::query()
            ->whereNotIn('id', $soldProductIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        return [
            'best_selling' => $bestSelling,
            'zero_sales' => $zeroSales,
        ];
    }

    /**
     * Pricing-plan interest and the inquiry→client→project pipeline,
     * strictly from the real fields the M9 inquiry pipeline already
     * tracks (`status`, `converted_client_id`) — no invented attribution
     * model connecting an inquiry to a sale it didn't actually cause.
     */
    public function inquiries(): array
    {
        $base = ContactSubmission::query()->whereBetween('created_at', [$this->range->start, $this->range->end]);

        $byStatus = DB::table('contact_submissions')
            ->whereBetween('created_at', [$this->range->start, $this->range->end])
            ->select('status')->selectRaw('COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        $byPlan = DB::table('contact_submissions')
            ->join('pricing_plans', 'pricing_plans.id', '=', 'contact_submissions.pricing_plan_id')
            ->whereBetween('contact_submissions.created_at', [$this->range->start, $this->range->end])
            ->select('pricing_plans.name as plan')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('pricing_plans.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['plan' => $row->plan, 'total' => (int) $row->total]);

        $total = (clone $base)->count();
        $converted = (clone $base)->whereNotNull('converted_client_id')->count();

        $convertedToProject = (clone $base)
            ->whereNotNull('converted_client_id')
            ->whereIn('converted_client_id', Project::query()->select('client_id')->distinct())
            ->count();

        return [
            'total' => $total,
            'by_status' => $byStatus,
            'by_plan' => $byPlan,
            'converted_to_client' => $converted,
            'converted_to_client_pct' => $total > 0 ? round(($converted / $total) * 100, 1) : null,
            'converted_to_project' => $convertedToProject,
        ];
    }

    public function clients(): array
    {
        $newOverTime = DB::table('clients')
            ->whereBetween('created_at', [$this->range->start, $this->range->end])
            ->selectRaw('DATE(created_at) as day')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(fn ($row) => ['day' => $row->day, 'total' => (int) $row->total]);

        $activeStatuses = [
            ProjectStatus::Planning->value, ProjectStatus::Active->value, ProjectStatus::Review->value,
            ProjectStatus::ClientApproval->value, ProjectStatus::OnHold->value,
        ];

        return [
            'total' => Client::query()->count(),
            'new_in_range' => Client::query()
                ->whereBetween('created_at', [$this->range->start, $this->range->end])
                ->count(),
            'new_over_time' => $newOverTime,
            'with_active_projects' => Client::query()
                ->whereHas('projects', fn ($q) => $q->whereIn('status', $activeStatuses))
                ->count(),
            'with_orders' => Order::query()
                ->whereNotNull('client_id')
                ->whereBetween('created_at', [$this->range->start, $this->range->end])
                ->distinct('client_id')
                ->count('client_id'),
        ];
    }

    public function projects(): array
    {
        $byStatus = DB::table('projects')
            ->select('status')->selectRaw('COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        $completedInRange = Project::query()
            ->where('status', ProjectStatus::Completed)
            ->whereBetween('updated_at', [$this->range->start, $this->range->end])
            ->count();

        $upcomingMilestones = ProjectMilestone::query()
            ->whereNotIn('status', ['complete'])
            ->whereNotNull('due_date')
            ->where('due_date', '>=', now()->toDateString())
            ->with('project:id,name,slug')
            ->orderBy('due_date')
            ->limit(8)
            ->get();

        $overdueMilestones = ProjectMilestone::query()
            ->whereNotIn('status', ['complete'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now()->toDateString())
            ->with('project:id,name,slug')
            ->orderBy('due_date')
            ->limit(8)
            ->get();

        return [
            'by_status' => $byStatus,
            'completed_in_range' => $completedInRange,
            'upcoming_milestones' => $upcomingMilestones,
            'overdue_milestones' => $overdueMilestones,
        ];
    }

    public function summary(): array
    {
        return [
            'range' => [
                'key' => $this->range->key,
                'start' => $this->range->start->toDateString(),
                'end' => $this->range->end->toDateString(),
            ],
            'revenue' => $this->revenue(),
            'orders' => $this->orders(),
            'products' => $this->products(),
            'inquiries' => $this->inquiries(),
            'clients' => $this->clients(),
            'projects' => $this->projects(),
        ];
    }
}
