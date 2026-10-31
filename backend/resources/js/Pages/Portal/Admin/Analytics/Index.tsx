import { router } from '@inertiajs/react';
import { AlertTriangle, Calendar, Download } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Input } from '@/components/ui/input';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { formatPrice } from '@/lib/formatPrice';
import { INQUIRY_STATUS_LABELS, INQUIRY_STATUS_STYLES } from '@/lib/inquiryStatus';
import { ORDER_STATUS_LABELS, ORDER_STATUS_STYLES } from '@/lib/orderStatus';
import { PAYMENT_STATUS_LABELS, PAYMENT_STATUS_STYLES } from '@/lib/paymentStatus';
import { PROJECT_STATUS_LABELS, PROJECT_STATUS_STYLES } from '@/lib/projectStatus';
import {
    type InquiryStatus,
    type OrderStatus,
    type PaymentStatus,
    type PricingCurrency,
    type ProjectStatus,
} from '@/types/models';

type DayCount = { day: string; total: number };
type RevenueRow = {
    currency: string;
    paid: number;
    pending: number;
    failed: number;
    refunded: number;
    order_count: number;
    paid_change_pct: number | null;
};
type CurrencyAverage = { currency: string; average: number; paid_count: number };
type ProductAgg = { product_name: string; units: number; revenue: number };
type CategoryAgg = { category: string; revenue: number };
type BestSeller = { product_id: number; product_name: string; units_sold: number; revenue: number };
type ZeroSaleProduct = { id: number; name: string; slug: string };
type PlanInterest = { plan: string; total: number };
type MilestoneRow = {
    id: number;
    title: string;
    due_date: string | null;
    status: string;
    project: { id: number; name: string; slug: string };
};

interface AnalyticsData {
    range: { key: string; start: string; end: string };
    revenue: RevenueRow[];
    orders: {
        total: number;
        by_status: Partial<Record<OrderStatus, number>>;
        by_payment_status: Partial<Record<PaymentStatus, number>>;
        over_time: DayCount[];
        average_order_value: CurrencyAverage[];
        by_product: ProductAgg[];
        by_category: CategoryAgg[];
    };
    products: { best_selling: BestSeller[]; zero_sales: ZeroSaleProduct[] };
    inquiries: {
        total: number;
        by_status: Partial<Record<InquiryStatus, number>>;
        by_plan: PlanInterest[];
        converted_to_client: number;
        converted_to_client_pct: number | null;
        converted_to_project: number;
    };
    clients: {
        total: number;
        new_in_range: number;
        new_over_time: DayCount[];
        with_active_projects: number;
        with_orders: number;
    };
    projects: {
        by_status: Partial<Record<ProjectStatus, number>>;
        completed_in_range: number;
        upcoming_milestones: MilestoneRow[];
        overdue_milestones: MilestoneRow[];
    };
}

const RANGE_OPTIONS: { key: string; label: string }[] = [
    { key: 'today', label: 'Today' },
    { key: '7d', label: 'Last 7 days' },
    { key: '30d', label: 'Last 30 days' },
    { key: 'this_month', label: 'This month' },
    { key: 'last_month', label: 'Last month' },
    { key: 'this_quarter', label: 'This quarter' },
    { key: 'this_year', label: 'This year' },
];

function StatCard({ label, value, hint }: { label: string; value: string | number; hint?: string }) {
    return (
        <div className="neu rounded-[16px] p-5">
            <p className="text-xs font-semibold uppercase tracking-wider text-dim">{label}</p>
            <p className="mt-2 font-display text-2xl font-semibold tracking-tight">{value}</p>
            {hint && <p className="mt-1 text-xs text-muted">{hint}</p>}
        </div>
    );
}

function EmptyState({ message }: { message: string }) {
    return <p className="py-8 text-center text-sm text-muted">{message}</p>;
}

function MiniBarChart({ data }: { data: DayCount[] }) {
    const max = Math.max(1, ...data.map((d) => d.total));

    if (data.length === 0) return <EmptyState message="No activity in this period." />;

    return (
        <div>
            <div
                className="flex h-24 items-end gap-1"
                role="img"
                aria-label={`${data.length}-day trend, peak ${max}`}
            >
                {data.map((d) => (
                    <div
                        key={d.day}
                        className="min-h-[2px] flex-1 rounded-t bg-accent/70"
                        style={{ height: `${Math.max(4, (d.total / max) * 100)}%` }}
                        title={`${d.day}: ${d.total}`}
                    />
                ))}
            </div>
            <div className="mt-1.5 flex justify-between text-[11px] text-dim">
                <span>{data[0]?.day}</span>
                <span>{data[data.length - 1]?.day}</span>
            </div>
        </div>
    );
}

function StatusBreakdown<T extends string>({
    counts,
    labels,
    styles,
}: {
    counts: Partial<Record<T, number>>;
    labels: Record<T, string>;
    styles: Record<T, string>;
}) {
    const entries = Object.entries(counts) as [T, number][];

    if (entries.length === 0) return <EmptyState message="No data in this period." />;

    return (
        <div className="flex flex-wrap gap-2">
            {entries.map(([status, count]) => (
                <span
                    key={status}
                    className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium ${styles[status]}`}
                >
                    {labels[status]}
                    <span className="tabular-nums">{count}</span>
                </span>
            ))}
        </div>
    );
}

export default function AnalyticsIndex({
    analytics,
    filters,
}: {
    analytics: AnalyticsData;
    filters: { range: string; from: string | null; to: string | null };
}) {
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');

    function applyRange(key: string) {
        router.get('/portal/admin/analytics', { range: key }, { preserveState: true, preserveScroll: true });
    }

    function applyCustomRange(e: FormEvent) {
        e.preventDefault();
        router.get(
            '/portal/admin/analytics',
            { range: 'custom', from, to },
            { preserveState: true, preserveScroll: true },
        );
    }

    const exportParams = new URLSearchParams({
        range: filters.range,
        ...(filters.from ? { from: filters.from } : {}),
        ...(filters.to ? { to: filters.to } : {}),
    }).toString();

    return (
        <PortalLayout>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">Analytics</h1>
                <a
                    href={`/portal/admin/analytics/export?${exportParams}`}
                    className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                >
                    <Download size={14} />
                    Export revenue CSV
                </a>
            </div>
            <p className="mt-1 text-sm text-muted">
                Real numbers from orders, inquiries, clients, and projects — {analytics.range.start} to{' '}
                {analytics.range.end}.
            </p>

            <div className="mt-6 flex flex-wrap items-center gap-2">
                {RANGE_OPTIONS.map((option) => (
                    <button
                        key={option.key}
                        type="button"
                        onClick={() => applyRange(option.key)}
                        className={`rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                            filters.range === option.key
                                ? 'border-accent bg-accent/10 text-accent'
                                : 'border-divider text-muted hover:text-ink'
                        }`}
                    >
                        {option.label}
                    </button>
                ))}
                <form onSubmit={applyCustomRange} className="flex flex-wrap items-center gap-2">
                    <Calendar size={14} className="text-dim" />
                    <Input
                        type="date"
                        value={from}
                        onChange={(e) => setFrom(e.target.value)}
                        className="h-9 w-[140px] rounded-full border-divider text-xs"
                    />
                    <span className="text-dim">–</span>
                    <Input
                        type="date"
                        value={to}
                        onChange={(e) => setTo(e.target.value)}
                        className="h-9 w-[140px] rounded-full border-divider text-xs"
                    />
                    <button
                        type="submit"
                        className={`rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                            filters.range === 'custom'
                                ? 'border-accent bg-accent/10 text-accent'
                                : 'border-divider text-muted hover:text-ink'
                        }`}
                    >
                        Apply
                    </button>
                </form>
            </div>

            <Tabs defaultValue="overview" className="mt-8">
                <TabsList>
                    <TabsTrigger value="overview">Overview</TabsTrigger>
                    <TabsTrigger value="products">Products</TabsTrigger>
                    <TabsTrigger value="pipeline">Pipeline</TabsTrigger>
                    <TabsTrigger value="clients">Clients</TabsTrigger>
                    <TabsTrigger value="projects">Projects</TabsTrigger>
                </TabsList>

                <TabsContent value="overview" className="mt-6 flex flex-col gap-6">
                    {analytics.revenue.length === 0 ? (
                        <div className="neu rounded-[16px] p-8">
                            <EmptyState message="No orders in this period yet." />
                        </div>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {analytics.revenue.map((row) => (
                                <div key={row.currency} className="neu rounded-[16px] p-5">
                                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                        Gross sales · {row.currency}
                                    </p>
                                    <p className="mt-2 font-display text-2xl font-semibold tracking-tight">
                                        {formatPrice(String(row.paid), row.currency as PricingCurrency)}
                                    </p>
                                    {row.paid_change_pct !== null && (
                                        <p
                                            className={`mt-1 text-xs ${row.paid_change_pct >= 0 ? 'text-emerald-500' : 'text-red-500'}`}
                                        >
                                            {row.paid_change_pct >= 0 ? '+' : ''}
                                            {row.paid_change_pct}% vs previous period
                                        </p>
                                    )}
                                    <div className="mt-4 flex flex-col gap-1 text-xs text-muted">
                                        <div className="flex justify-between">
                                            <span>Pending</span>
                                            <span>
                                                {formatPrice(
                                                    String(row.pending),
                                                    row.currency as PricingCurrency,
                                                )}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span>Failed</span>
                                            <span>
                                                {formatPrice(
                                                    String(row.failed),
                                                    row.currency as PricingCurrency,
                                                )}
                                            </span>
                                        </div>
                                        <div className="flex justify-between">
                                            <span>Refunded</span>
                                            <span>
                                                {formatPrice(
                                                    String(row.refunded),
                                                    row.currency as PricingCurrency,
                                                )}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}

                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-[1fr_1fr]">
                        <div className="neu rounded-[16px] p-6">
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                Orders over time
                            </p>
                            <p className="mt-1 text-lg font-semibold">{analytics.orders.total} total</p>
                            <div className="mt-4">
                                <MiniBarChart data={analytics.orders.over_time} />
                            </div>
                        </div>
                        <div className="neu rounded-[16px] p-6">
                            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                Average order value
                            </p>
                            {analytics.orders.average_order_value.length === 0 ? (
                                <EmptyState message="No paid orders yet." />
                            ) : (
                                <div className="mt-3 flex flex-col gap-2">
                                    {analytics.orders.average_order_value.map((row) => (
                                        <div
                                            key={row.currency}
                                            className="flex items-center justify-between text-sm"
                                        >
                                            <span className="text-muted">
                                                {row.currency} · {row.paid_count} paid
                                            </span>
                                            <span className="font-medium text-ink">
                                                {formatPrice(
                                                    String(row.average),
                                                    row.currency as PricingCurrency,
                                                )}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="neu rounded-[16px] p-6">
                            <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-dim">
                                Order status
                            </p>
                            <StatusBreakdown
                                counts={analytics.orders.by_status}
                                labels={ORDER_STATUS_LABELS}
                                styles={ORDER_STATUS_STYLES}
                            />
                        </div>
                        <div className="neu rounded-[16px] p-6">
                            <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-dim">
                                Payment status
                            </p>
                            <StatusBreakdown
                                counts={analytics.orders.by_payment_status}
                                labels={PAYMENT_STATUS_LABELS}
                                styles={PAYMENT_STATUS_STYLES}
                            />
                        </div>
                    </div>
                </TabsContent>

                <TabsContent value="products" className="mt-6 flex flex-col gap-6">
                    <div className="neu rounded-[16px] p-6">
                        <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-dim">
                            Best-selling products
                        </p>
                        {analytics.products.best_selling.length === 0 ? (
                            <EmptyState message="No paid orders in this period yet." />
                        ) : (
                            <div className="flex flex-col divide-y divide-divider">
                                {analytics.products.best_selling.map((row) => (
                                    <div
                                        key={row.product_id}
                                        className="flex items-center justify-between gap-4 py-3 text-sm"
                                    >
                                        <span className="text-ink">{row.product_name}</span>
                                        <div className="flex shrink-0 items-center gap-4 text-xs text-muted">
                                            <span>{row.units_sold} sold</span>
                                            <span className="font-medium text-ink">
                                                {row.revenue.toLocaleString()}
                                            </span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="neu rounded-[16px] p-6">
                            <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-dim">
                                Revenue by category
                            </p>
                            {analytics.orders.by_category.length === 0 ? (
                                <EmptyState message="No sales in this period yet." />
                            ) : (
                                <div className="flex flex-col gap-2">
                                    {analytics.orders.by_category.map((row) => (
                                        <div key={row.category} className="flex justify-between text-sm">
                                            <span className="text-muted">{row.category}</span>
                                            <span className="font-medium text-ink">
                                                {row.revenue.toLocaleString()}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                        <div className="neu rounded-[16px] p-6">
                            <p className="mb-1 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-dim">
                                <AlertTriangle size={12} />
                                Active products with zero sales
                            </p>
                            {analytics.products.zero_sales.length === 0 ? (
                                <p className="mt-3 text-sm text-emerald-500">
                                    Every active product has sold at least once.
                                </p>
                            ) : (
                                <div className="mt-3 flex flex-col gap-1.5">
                                    {analytics.products.zero_sales.map((product) => (
                                        <a
                                            key={product.id}
                                            href={`/portal/admin/commerce/products/${product.slug}/edit`}
                                            className="text-sm text-muted hover:text-ink hover:underline"
                                        >
                                            {product.name}
                                        </a>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </TabsContent>

                <TabsContent value="pipeline" className="mt-6 flex flex-col gap-6">
                    <div className="grid gap-4 sm:grid-cols-3">
                        <StatCard label="Inquiries" value={analytics.inquiries.total} />
                        <StatCard
                            label="Converted to client"
                            value={analytics.inquiries.converted_to_client}
                            hint={
                                analytics.inquiries.converted_to_client_pct !== null
                                    ? `${analytics.inquiries.converted_to_client_pct}% of inquiries`
                                    : undefined
                            }
                        />
                        <StatCard
                            label="Converted client → project"
                            value={analytics.inquiries.converted_to_project}
                        />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="neu rounded-[16px] p-6">
                            <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-dim">
                                Inquiry status
                            </p>
                            <StatusBreakdown
                                counts={analytics.inquiries.by_status}
                                labels={INQUIRY_STATUS_LABELS}
                                styles={INQUIRY_STATUS_STYLES}
                            />
                        </div>
                        <div className="neu rounded-[16px] p-6">
                            <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-dim">
                                Plan interest
                            </p>
                            {analytics.inquiries.by_plan.length === 0 ? (
                                <EmptyState message="No plan interest recorded in this period." />
                            ) : (
                                <div className="flex flex-col gap-2">
                                    {analytics.inquiries.by_plan.map((row) => (
                                        <div key={row.plan} className="flex justify-between text-sm">
                                            <span className="text-muted">{row.plan}</span>
                                            <span className="font-medium text-ink">{row.total}</span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </TabsContent>

                <TabsContent value="clients" className="mt-6 flex flex-col gap-6">
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <StatCard label="Total clients" value={analytics.clients.total} />
                        <StatCard label="New in period" value={analytics.clients.new_in_range} />
                        <StatCard
                            label="With active projects"
                            value={analytics.clients.with_active_projects}
                        />
                        <StatCard label="With orders in period" value={analytics.clients.with_orders} />
                    </div>
                    <div className="neu rounded-[16px] p-6">
                        <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-dim">
                            New clients over time
                        </p>
                        <MiniBarChart data={analytics.clients.new_over_time} />
                    </div>
                </TabsContent>

                <TabsContent value="projects" className="mt-6 flex flex-col gap-6">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="neu rounded-[16px] p-6">
                            <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-dim">
                                Projects by status
                            </p>
                            <StatusBreakdown
                                counts={analytics.projects.by_status}
                                labels={PROJECT_STATUS_LABELS}
                                styles={PROJECT_STATUS_STYLES}
                            />
                        </div>
                        <StatCard label="Completed in period" value={analytics.projects.completed_in_range} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="neu rounded-[16px] p-6">
                            <p className="mb-3 text-xs font-semibold uppercase tracking-wider text-dim">
                                Upcoming milestones
                            </p>
                            {analytics.projects.upcoming_milestones.length === 0 ? (
                                <EmptyState message="Nothing due soon." />
                            ) : (
                                <div className="flex flex-col divide-y divide-divider">
                                    {analytics.projects.upcoming_milestones.map((m) => (
                                        <div key={m.id} className="py-2.5 text-sm">
                                            <p className="text-ink">{m.title}</p>
                                            <p className="text-xs text-dim">
                                                {m.project.name} · due {m.due_date}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                        <div className="neu rounded-[16px] p-6">
                            <p className="mb-3 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider text-dim">
                                <AlertTriangle size={12} />
                                Overdue milestones
                            </p>
                            {analytics.projects.overdue_milestones.length === 0 ? (
                                <p className="text-sm text-emerald-500">Nothing overdue.</p>
                            ) : (
                                <div className="flex flex-col divide-y divide-divider">
                                    {analytics.projects.overdue_milestones.map((m) => (
                                        <div key={m.id} className="py-2.5 text-sm">
                                            <p className="text-ink">{m.title}</p>
                                            <p className="text-xs text-red-500">
                                                {m.project.name} · was due {m.due_date}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </TabsContent>
            </Tabs>
        </PortalLayout>
    );
}
