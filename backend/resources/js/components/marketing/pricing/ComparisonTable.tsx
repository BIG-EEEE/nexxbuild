import { Check, Minus } from 'lucide-react';
import { type PricingFeature, type PricingPlan } from '@/types/models';

/**
 * Sticky first column + horizontal scroll on mobile, not stacked cards —
 * the same pattern the Worksuite reference uses, and the brief's own
 * suggestion ("sticky plan labels where appropriate") points the same way.
 * Rows are the union of every feature attached to any of the visible
 * plans, grouped by PricingFeature.group.
 */
export function ComparisonTable({ plans }: { plans: PricingPlan[] }) {
    const featureMap = new Map<number, PricingFeature>();
    plans.forEach((plan) => plan.features?.forEach((feature) => featureMap.set(feature.id, feature)));
    const allFeatures = Array.from(featureMap.values());

    if (allFeatures.length === 0) return null;

    const groups = new Map<string, PricingFeature[]>();
    allFeatures.forEach((feature) => {
        const key = feature.group ?? '';
        groups.set(key, [...(groups.get(key) ?? []), feature]);
    });

    return (
        <div className="neu overflow-hidden rounded-[20px] p-2">
            <div className="overflow-x-auto">
                <table className="w-full min-w-[640px] border-collapse text-sm">
                    <thead>
                        <tr>
                            <th className="sticky left-0 z-10 bg-surface p-4 text-left"></th>
                            {plans.map((plan) => (
                                <th
                                    key={plan.id}
                                    className="p-4 text-center font-display font-semibold tracking-tight"
                                >
                                    {plan.name}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    {Array.from(groups.entries()).map(([group, features]) => (
                        <tbody key={group || 'ungrouped'}>
                            {group && (
                                <tr>
                                    <td
                                        colSpan={plans.length + 1}
                                        className="sticky left-0 bg-canvas px-4 py-2 text-xs font-semibold uppercase tracking-wider text-dim"
                                    >
                                        {group}
                                    </td>
                                </tr>
                            )}
                            {features.map((feature) => (
                                <tr key={feature.id} className="border-t border-divider">
                                    <td className="sticky left-0 z-10 bg-surface px-4 py-3.5 text-muted">
                                        {feature.name}
                                    </td>
                                    {plans.map((plan) => {
                                        const attached = plan.features?.find((f) => f.id === feature.id);
                                        const included = attached?.pivot?.is_included !== false && !!attached;
                                        return (
                                            <td key={plan.id} className="px-4 py-3.5 text-center">
                                                {attached?.pivot?.value_override ? (
                                                    <span className="text-ink">
                                                        {attached.pivot.value_override}
                                                    </span>
                                                ) : included ? (
                                                    <Check
                                                        size={16}
                                                        className="mx-auto text-accent"
                                                        aria-label="Included"
                                                    />
                                                ) : (
                                                    <Minus
                                                        size={14}
                                                        className="mx-auto text-dim"
                                                        aria-label="Not included"
                                                    />
                                                )}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                    ))}
                </table>
            </div>
        </div>
    );
}
