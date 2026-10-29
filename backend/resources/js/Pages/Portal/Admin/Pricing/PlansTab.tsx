import { router } from '@inertiajs/react';
import { ChevronDown, ChevronUp, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { PlanFormDialog } from '@/Pages/Portal/Admin/Pricing/PlanFormDialog';
import {
    type PricingCategory,
    type PricingCurrency,
    type PricingFeature,
    type PricingPlan,
} from '@/types/models';

type MinimalService = { id: number; name: string };
type MinimalProject = { id: number; name: string; slug: string };

function formatAmount(amount: string): string {
    const n = Number(amount);
    return Number.isInteger(n)
        ? n.toLocaleString()
        : n.toLocaleString(undefined, { minimumFractionDigits: 2 });
}

function FeatureManager({ plan, allFeatures }: { plan: PricingPlan; allFeatures: PricingFeature[] }) {
    const attachedIds = new Set((plan.features ?? []).map((f) => f.id));

    function toggle(feature: PricingFeature) {
        const attached = plan.features?.find((f) => f.id === feature.id);
        if (attached) {
            router.delete(`/portal/admin/pricing-plans/${plan.id}/features/${feature.id}`, {
                preserveScroll: true,
            });
        } else {
            router.post(
                `/portal/admin/pricing-plans/${plan.id}/features`,
                { pricing_feature_id: feature.id, is_included: true },
                { preserveScroll: true },
            );
        }
    }

    return (
        <div className="border-t border-divider bg-canvas/40 p-4">
            <p className="mb-2 text-xs font-semibold uppercase tracking-wider text-dim">
                Features on this plan
            </p>
            {allFeatures.length === 0 ? (
                <p className="text-sm text-muted">Add features from the Features tab first.</p>
            ) : (
                <div className="flex flex-wrap gap-2">
                    {allFeatures.map((feature) => {
                        const active = attachedIds.has(feature.id);
                        return (
                            <button
                                key={feature.id}
                                type="button"
                                onClick={() => toggle(feature)}
                                className={`rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                                    active
                                        ? 'border-accent bg-accent/10 text-accent'
                                        : 'border-divider text-muted hover:text-ink'
                                }`}
                            >
                                {feature.name}
                            </button>
                        );
                    })}
                </div>
            )}
        </div>
    );
}

export function PlansTab({
    plans,
    categories,
    features,
    services,
    projects,
    currencies,
}: {
    plans: PricingPlan[];
    categories: PricingCategory[];
    features: PricingFeature[];
    services: MinimalService[];
    projects: MinimalProject[];
    currencies: PricingCurrency[];
}) {
    const [formOpen, setFormOpen] = useState(false);
    const [editingPlan, setEditingPlan] = useState<PricingPlan | null>(null);
    const [expandedId, setExpandedId] = useState<number | null>(null);

    function openCreate() {
        setEditingPlan(null);
        setFormOpen(true);
    }

    function openEdit(plan: PricingPlan) {
        setEditingPlan(plan);
        setFormOpen(true);
    }

    function destroy(plan: PricingPlan) {
        if (!confirm(`Delete "${plan.name}"?`)) return;
        router.delete(`/portal/admin/pricing-plans/${plan.id}`, { preserveScroll: true });
    }

    function move(index: number, direction: -1 | 1) {
        const target = index + direction;
        if (target < 0 || target >= plans.length) return;
        const order = plans.map((p) => p.id);
        [order[index], order[target]] = [order[target], order[index]];
        router.post('/portal/admin/pricing-plans-reorder', { order }, { preserveScroll: true });
    }

    return (
        <div className="flex flex-col gap-6">
            <div className="flex justify-end">
                <Button type="button" size="sm" onClick={openCreate}>
                    <Plus size={15} />
                    New plan
                </Button>
            </div>

            <div className="neu divide-y divide-divider rounded-[16px]">
                {plans.length === 0 && <p className="p-6 text-sm text-muted">No pricing plans yet.</p>}
                {plans.map((plan, i) => {
                    const primaryPrice = plan.prices?.[0];
                    return (
                        <div key={plan.id}>
                            <div className="flex flex-wrap items-center justify-between gap-3 p-4">
                                <div className="min-w-0">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-medium">{plan.name}</span>
                                        {plan.is_featured && (
                                            <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] font-medium text-accent">
                                                Featured
                                            </span>
                                        )}
                                        {!plan.is_active && (
                                            <span className="rounded-full bg-dim/10 px-2 py-0.5 text-[11px] text-dim">
                                                Hidden
                                            </span>
                                        )}
                                    </div>
                                    <p className="mt-0.5 text-sm text-muted">
                                        {plan.category?.name ?? 'Uncategorized'}
                                        {plan.price_display_mode === 'custom_quote'
                                            ? ' · Custom quote'
                                            : primaryPrice
                                              ? ` · ${primaryPrice.currency} ${formatAmount(primaryPrice.amount)}`
                                              : ' · No price set'}
                                    </p>
                                </div>
                                <div className="flex shrink-0 items-center gap-1">
                                    <button
                                        type="button"
                                        disabled={i === 0}
                                        onClick={() => move(i, -1)}
                                        className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                        aria-label={`Move ${plan.name} up`}
                                    >
                                        <ChevronUp size={14} />
                                    </button>
                                    <button
                                        type="button"
                                        disabled={i === plans.length - 1}
                                        onClick={() => move(i, 1)}
                                        className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                        aria-label={`Move ${plan.name} down`}
                                    >
                                        <ChevronDown size={14} />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setExpandedId(expandedId === plan.id ? null : plan.id)}
                                        className="rounded-full border border-divider px-3 py-1 text-xs text-muted hover:text-ink"
                                    >
                                        Features
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => openEdit(plan)}
                                        className="rounded-full border border-divider px-3 py-1 text-xs text-muted hover:text-ink"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => destroy(plan)}
                                        className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                        aria-label={`Delete ${plan.name}`}
                                    >
                                        <Trash2 size={15} />
                                    </button>
                                </div>
                            </div>
                            {expandedId === plan.id && <FeatureManager plan={plan} allFeatures={features} />}
                        </div>
                    );
                })}
            </div>

            <PlanFormDialog
                // Forces a fresh instance per target plan — this dialog's
                // useForm state (including slug) was previously initialized
                // once and never resynced, so switching from editing one
                // plan straight to another (or to "new") without closing
                // in between could show stale data left over from
                // whichever plan was open before it.
                key={editingPlan?.id ?? 'new'}
                open={formOpen}
                onOpenChange={setFormOpen}
                plan={editingPlan}
                categories={categories}
                services={services}
                projects={projects}
                currencies={currencies}
            />
        </div>
    );
}
