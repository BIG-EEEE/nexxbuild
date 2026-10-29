import { useForm, router } from '@inertiajs/react';
import { ChevronDown, ChevronUp, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { type PricingFeature } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export function FeaturesTab({ features, icons }: { features: PricingFeature[]; icons: string[] }) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: '',
        description: '',
        icon: icons[0] ?? '',
        group: '',
        order: features.length,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (editingId) {
            put(`/portal/admin/pricing-features/${editingId}`, {
                onSuccess: () => {
                    reset();
                    setEditingId(null);
                },
            });
            return;
        }
        post('/portal/admin/pricing-features', { onSuccess: () => reset() });
    }

    function edit(feature: PricingFeature) {
        setEditingId(feature.id);
        setData({
            name: feature.name,
            description: feature.description ?? '',
            icon: feature.icon ?? icons[0] ?? '',
            group: feature.group ?? '',
            order: feature.order,
        });
    }

    function destroy(feature: PricingFeature) {
        if (!confirm(`Delete "${feature.name}"? It will be removed from every plan.`)) return;
        router.delete(`/portal/admin/pricing-features/${feature.id}`, { preserveScroll: true });
    }

    function move(index: number, direction: -1 | 1) {
        const target = index + direction;
        if (target < 0 || target >= features.length) return;
        const order = features.map((f) => f.id);
        [order[index], order[target]] = [order[target], order[index]];
        router.post('/portal/admin/pricing-features-reorder', { order }, { preserveScroll: true });
    }

    return (
        <div className="flex flex-col gap-6">
            <p className="text-sm text-muted">
                The master feature list — attach these to individual plans from the Plans tab. Optionally
                group them (e.g. &quot;Design&quot;, &quot;Support&quot;) to organize the comparison table.
            </p>

            <form onSubmit={submit} className="neu grid gap-4 rounded-[16px] p-6 sm:grid-cols-5">
                <Field label="Name" htmlFor="pf_name" error={errors.name}>
                    <Input
                        id="pf_name"
                        className={inputClasses}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                    />
                </Field>
                <Field label="Description (optional)" htmlFor="pf_description" error={errors.description}>
                    <Input
                        id="pf_description"
                        className={inputClasses}
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                    />
                </Field>
                <Field label="Icon" htmlFor="pf_icon">
                    <select
                        id="pf_icon"
                        value={data.icon}
                        onChange={(e) => setData('icon', e.target.value)}
                        className={inputClasses}
                    >
                        {icons.map((icon) => (
                            <option key={icon} value={icon}>
                                {icon}
                            </option>
                        ))}
                    </select>
                </Field>
                <Field label="Group (optional)" htmlFor="pf_group" error={errors.group}>
                    <Input
                        id="pf_group"
                        className={inputClasses}
                        value={data.group}
                        onChange={(e) => setData('group', e.target.value)}
                        placeholder="Design, Support…"
                    />
                </Field>
                <div className="flex items-end gap-2">
                    <Button type="submit" disabled={processing} className="w-full justify-center">
                        {editingId ? 'Save' : 'Add'}
                    </Button>
                    {editingId && (
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setEditingId(null);
                                reset();
                            }}
                        >
                            Cancel
                        </Button>
                    )}
                </div>
            </form>

            <div className="neu divide-y divide-divider rounded-[16px]">
                {features.length === 0 && <p className="p-6 text-sm text-muted">No pricing features yet.</p>}
                {features.map((feature, i) => (
                    <div key={feature.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div className="flex min-w-0 items-center gap-3">
                            <span className="rounded-full border border-divider px-2 py-0.5 text-[11px] text-dim">
                                {feature.icon}
                            </span>
                            <span className="font-medium">{feature.name}</span>
                            {feature.group && (
                                <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] text-accent">
                                    {feature.group}
                                </span>
                            )}
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <button
                                type="button"
                                disabled={i === 0}
                                onClick={() => move(i, -1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${feature.name} up`}
                            >
                                <ChevronUp size={14} />
                            </button>
                            <button
                                type="button"
                                disabled={i === features.length - 1}
                                onClick={() => move(i, 1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${feature.name} down`}
                            >
                                <ChevronDown size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => edit(feature)}
                                className="rounded-full border border-divider px-3 py-1 text-xs text-muted hover:text-ink"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={() => destroy(feature)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Delete ${feature.name}`}
                            >
                                <Trash2 size={15} />
                            </button>
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
