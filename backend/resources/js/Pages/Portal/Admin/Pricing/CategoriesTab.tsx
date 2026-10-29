import { useForm, router } from '@inertiajs/react';
import { ChevronDown, ChevronUp, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { SlugField } from '@/components/ui/slug-field';
import { type PricingCategory } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export function CategoriesTab({ categories }: { categories: PricingCategory[] }) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const { data, setData, post, put, processing, errors, reset } = useForm({
        slug: '',
        name: '',
        description: '',
        is_active: true,
        order: categories.length,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (editingId) {
            put(`/portal/admin/pricing-categories/${editingId}`, {
                onSuccess: () => {
                    reset();
                    setEditingId(null);
                },
            });
            return;
        }
        post('/portal/admin/pricing-categories', { onSuccess: () => reset() });
    }

    function edit(category: PricingCategory) {
        setEditingId(category.id);
        setData({
            slug: category.slug,
            name: category.name,
            description: category.description ?? '',
            is_active: category.is_active,
            order: category.order,
        });
    }

    function destroy(category: PricingCategory) {
        if (!confirm(`Delete "${category.name}"? Plans in this category become uncategorized.`)) return;
        router.delete(`/portal/admin/pricing-categories/${category.id}`, { preserveScroll: true });
    }

    function toggleActive(category: PricingCategory) {
        router.put(
            `/portal/admin/pricing-categories/${category.id}`,
            {
                slug: category.slug,
                name: category.name,
                description: category.description,
                is_active: !category.is_active,
                order: category.order,
            },
            { preserveScroll: true },
        );
    }

    function move(index: number, direction: -1 | 1) {
        const target = index + direction;
        if (target < 0 || target >= categories.length) return;
        const order = categories.map((c) => c.id);
        [order[index], order[target]] = [order[target], order[index]];
        router.post('/portal/admin/pricing-categories-reorder', { order }, { preserveScroll: true });
    }

    return (
        <div className="flex flex-col gap-6">
            <form onSubmit={submit} className="neu grid gap-4 rounded-[16px] p-6 sm:grid-cols-4">
                <Field label="Name" htmlFor="pc_name" error={errors.name}>
                    <Input
                        id="pc_name"
                        className={inputClasses}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                    />
                </Field>
                <SlugField
                    key={editingId ?? 'new'}
                    source={data.name}
                    value={data.slug}
                    onChange={(slug) => setData('slug', slug)}
                    error={errors.slug}
                    htmlFor="pc_slug"
                />
                <Field label="Description (optional)" htmlFor="pc_description" error={errors.description}>
                    <Input
                        id="pc_description"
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

            <div className="neu divide-y divide-divider rounded-[16px]">
                {categories.length === 0 && (
                    <p className="p-6 text-sm text-muted">No pricing categories yet.</p>
                )}
                {categories.map((category, i) => (
                    <div key={category.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div className="min-w-0">
                            <span className="font-medium">{category.name}</span>
                            {category.description && (
                                <span className="ml-2 text-sm text-dim">{category.description}</span>
                            )}
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <button
                                type="button"
                                disabled={i === 0}
                                onClick={() => move(i, -1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${category.name} up`}
                            >
                                <ChevronUp size={14} />
                            </button>
                            <button
                                type="button"
                                disabled={i === categories.length - 1}
                                onClick={() => move(i, 1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${category.name} down`}
                            >
                                <ChevronDown size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => toggleActive(category)}
                                className={`rounded-full border px-3 py-1 text-xs transition-colors ${
                                    category.is_active
                                        ? 'border-accent bg-accent/10 text-accent'
                                        : 'border-divider text-dim hover:text-ink'
                                }`}
                            >
                                {category.is_active ? 'Active' : 'Hidden'}
                            </button>
                            <button
                                type="button"
                                onClick={() => edit(category)}
                                className="rounded-full border border-divider px-3 py-1 text-xs text-muted hover:text-ink"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={() => destroy(category)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Delete ${category.name}`}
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
