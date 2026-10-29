import { useForm, router } from '@inertiajs/react';
import { ChevronDown, ChevronUp, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { type TrustItem } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function TrustItemsIndex({ trustItems, icons }: { trustItems: TrustItem[]; icons: string[] }) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const { data, setData, post, put, processing, errors, reset } = useForm({
        icon: icons[0] ?? '',
        name: '',
        description: '',
        is_active: true,
        order: trustItems.length,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (editingId) {
            put(`/portal/admin/trust-items/${editingId}`, {
                onSuccess: () => {
                    reset();
                    setEditingId(null);
                },
            });
            return;
        }
        post('/portal/admin/trust-items', { onSuccess: () => reset() });
    }

    function edit(item: TrustItem) {
        setEditingId(item.id);
        setData({
            icon: item.icon ?? icons[0] ?? '',
            name: item.name,
            description: item.description,
            is_active: item.is_active,
            order: item.order,
        });
    }

    function destroy(item: TrustItem) {
        if (!confirm(`Remove "${item.name}"?`)) return;
        router.delete(`/portal/admin/trust-items/${item.id}`, { preserveScroll: true });
    }

    function move(index: number, direction: -1 | 1) {
        const target = index + direction;
        if (target < 0 || target >= trustItems.length) return;
        const order = trustItems.map((i) => i.id);
        [order[index], order[target]] = [order[target], order[index]];
        router.post('/portal/admin/trust-items-reorder', { order }, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Trust items</h1>
            <p className="mt-1 text-sm text-muted">
                The proof points shown in the homepage&apos;s &quot;Evidence, not adjectives&quot; section.
            </p>

            <form onSubmit={submit} className="neu mt-8 grid gap-4 rounded-[16px] p-6 sm:grid-cols-4">
                <Field label="Icon" htmlFor="ti_icon">
                    <select
                        id="ti_icon"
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
                <Field label="Name" htmlFor="ti_name" error={errors.name}>
                    <Input
                        id="ti_name"
                        className={inputClasses}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                    />
                </Field>
                <Field label="Description" htmlFor="ti_description" error={errors.description}>
                    <Input
                        id="ti_description"
                        className={inputClasses}
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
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

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {trustItems.length === 0 && <p className="p-6 text-sm text-muted">No trust items yet.</p>}
                {trustItems.map((item, i) => (
                    <div key={item.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div className="flex min-w-0 items-center gap-3">
                            <span className="rounded-full border border-divider px-2 py-0.5 text-[11px] text-dim">
                                {item.icon}
                            </span>
                            <span className="font-medium">{item.name}</span>
                            <span className="truncate text-xs text-dim">{item.description}</span>
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <button
                                type="button"
                                disabled={i === 0}
                                onClick={() => move(i, -1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${item.name} up`}
                            >
                                <ChevronUp size={14} />
                            </button>
                            <button
                                type="button"
                                disabled={i === trustItems.length - 1}
                                onClick={() => move(i, 1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${item.name} down`}
                            >
                                <ChevronDown size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => edit(item)}
                                className="rounded-full border border-divider px-3 py-1 text-xs text-muted hover:text-ink"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={() => destroy(item)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Delete ${item.name}`}
                            >
                                <Trash2 size={15} />
                            </button>
                        </div>
                    </div>
                ))}
            </div>
        </PortalLayout>
    );
}
