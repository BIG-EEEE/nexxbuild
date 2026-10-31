type HistoryDay = { date: string; status: string };

const SEGMENT_CLASSES: Record<string, string> = {
    operational: 'bg-emerald-500',
    degraded: 'bg-amber-500',
    outage: 'bg-red-500',
    no_data: 'bg-divider',
    not_launched: 'border border-dashed border-divider bg-transparent',
};

const SEGMENT_LABEL: Record<string, string> = {
    operational: 'operational',
    degraded: 'degraded performance',
    outage: 'outage',
    no_data: 'no monitoring data',
    not_launched: 'before this service launched',
};

/**
 * The 90-day history strip (M14) — every segment maps to a real day's
 * worth of StatusObservation rows via StatusReportService::history().
 * Never a randomly-generated "all green" bar: `no_data` renders as flat
 * grey, `not_launched` as an empty outline, and neither counts toward
 * uptime.
 */
export function StatusHistoryBar({ history }: { history: HistoryDay[] }) {
    return (
        <div>
            {/* Each segment gets a real minimum width rather than being
                squeezed to illegibility on narrow screens — the bar
                scrolls horizontally within its own bounds instead
                (same intentional-horizontal-scroll pattern used
                elsewhere, e.g. the pricing comparison table), so a phone
                can still read individual days by scrolling the strip. */}
            <div className="overflow-x-auto">
                <div
                    className="flex h-8 items-stretch gap-[2px]"
                    role="img"
                    aria-label={`${history.length}-day status history`}
                >
                    {history.map((day) => (
                        <div
                            key={day.date}
                            title={`${day.date}: ${SEGMENT_LABEL[day.status] ?? day.status}`}
                            className={`h-full w-2 shrink-0 rounded-[2px] sm:w-auto sm:flex-1 ${SEGMENT_CLASSES[day.status] ?? 'bg-divider'}`}
                        />
                    ))}
                </div>
            </div>
            <div className="mt-1.5 flex justify-between text-[11px] text-dim">
                <span>{history.length} days ago</span>
                <span>Today</span>
            </div>
        </div>
    );
}
