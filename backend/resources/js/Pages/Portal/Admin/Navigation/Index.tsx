import { useForm, router } from '@inertiajs/react';
import { ChevronDown, ChevronUp, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { type NavigationItem } from '@/types/models';

type MinimalPage = { id: number; title: string; slug: string };

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

function GroupList({
    title,
    description,
    items,
    onEdit,
    onDestroy,
    onToggle,
    onMove,
}: {
    title: string;
    description: string;
    items: NavigationItem[];
    onEdit: (item: NavigationItem) => void;
    onDestroy: (item: NavigationItem) => void;
    onToggle: (item: NavigationItem) => void;
    onMove: (items: NavigationItem[], index: number, direction: -1 | 1) => void;
}) {
    return (
        <div>
            <p className="text-xs font-semibold uppercase tracking-wider text-dim">{title}</p>
            <p className="mt-1 text-sm text-muted">{description}</p>
            <div className="neu mt-3 divide-y divide-divider rounded-[16px]">
                {items.length === 0 && <p className="p-6 text-sm text-muted">No items yet.</p>}
                {items.map((item, i) => (
                    <div key={item.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div className="flex min-w-0 items-center gap-3">
                            <span className="font-medium">{item.label}</span>
                            <span className="truncate text-xs text-dim">{item.href}</span>
                            {item.is_external && (
                                <span className="shrink-0 rounded-full border border-divider px-2 py-0.5 text-[11px] text-dim">
                                    External
                                </span>
                            )}
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <button
                                type="button"
                                disabled={i === 0}
                                onClick={() => onMove(items, i, -1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${item.label} up`}
                            >
                                <ChevronUp size={14} />
                            </button>
                            <button
                                type="button"
                                disabled={i === items.length - 1}
                                onClick={() => onMove(items, i, 1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${item.label} down`}
                            >
                                <ChevronDown size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => onToggle(item)}
                                className={`rounded-full border px-3 py-1 text-xs transition-colors ${
                                    item.is_active
                                        ? 'border-accent bg-accent/10 text-accent'
                                        : 'border-divider text-dim hover:text-ink'
                                }`}
                            >
                                {item.is_active ? 'Active' : 'Hidden'}
                            </button>
                            <button
                                type="button"
                                onClick={() => onEdit(item)}
                                className="rounded-full border border-divider px-3 py-1 text-xs text-muted hover:text-ink"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={() => onDestroy(item)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Delete ${item.label}`}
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

export default function NavigationIndex({
    navigationItems,
    pages,
}: {
    navigationItems: NavigationItem[];
    pages: MinimalPage[];
}) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const { data, setData, post, put, processing, errors, reset } = useForm({
        label: '',
        href: '',
        group: 'primary' as 'primary' | 'footer',
        is_external: false,
        open_in_new_tab: false,
        order: navigationItems.length,
    });

    const primary = navigationItems.filter((i) => i.group === 'primary');
    const footer = navigationItems.filter((i) => i.group === 'footer');

    function submit(e: FormEvent) {
        e.preventDefault();
        if (editingId) {
            put(`/portal/admin/navigation/${editingId}`, {
                onSuccess: () => {
                    reset();
                    setEditingId(null);
                },
            });
            return;
        }
        post('/portal/admin/navigation', { onSuccess: () => reset() });
    }

    function edit(item: NavigationItem) {
        setEditingId(item.id);
        setData({
            label: item.label,
            href: item.href,
            group: item.group,
            is_external: item.is_external,
            open_in_new_tab: item.open_in_new_tab,
            order: item.order,
        });
    }

    function destroy(item: NavigationItem) {
        if (!confirm(`Remove "${item.label}"?`)) return;
        router.delete(`/portal/admin/navigation/${item.id}`, { preserveScroll: true });
    }

    function toggleActive(item: NavigationItem) {
        router.put(
            `/portal/admin/navigation/${item.id}`,
            {
                label: item.label,
                href: item.href,
                group: item.group,
                is_active: !item.is_active,
                is_external: item.is_external,
                open_in_new_tab: item.open_in_new_tab,
                order: item.order,
            },
            { preserveScroll: true },
        );
    }

    function move(items: NavigationItem[], index: number, direction: -1 | 1) {
        const target = index + direction;
        if (target < 0 || target >= items.length) return;
        const order = items.map((i) => i.id);
        [order[index], order[target]] = [order[target], order[index]];
        router.post('/portal/admin/navigation-reorder', { order }, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Navigation</h1>
            <p className="mt-1 text-sm text-muted">
                Header and footer links — one manager for both, split by group below.
            </p>

            <form onSubmit={submit} className="neu mt-8 grid gap-4 rounded-[16px] p-6 sm:grid-cols-5">
                <Field label="Label" htmlFor="nav_label" error={errors.label}>
                    <Input
                        id="nav_label"
                        className={inputClasses}
                        value={data.label}
                        onChange={(e) => setData('label', e.target.value)}
                    />
                </Field>
                <Field label="URL / route" htmlFor="nav_href" error={errors.href}>
                    <Input
                        id="nav_href"
                        className={inputClasses}
                        value={data.href}
                        onChange={(e) => setData('href', e.target.value)}
                        placeholder="/work or https://…"
                    />
                    {pages.length > 0 && (
                        <select
                            className={`${inputClasses} mt-2`}
                            value=""
                            onChange={(e) => {
                                if (e.target.value) setData('href', `/${e.target.value}`);
                            }}
                        >
                            <option value="">…or link to a page</option>
                            {pages.map((page) => (
                                <option key={page.id} value={page.slug}>
                                    {page.title}
                                </option>
                            ))}
                        </select>
                    )}
                </Field>
                <Field label="Group" htmlFor="nav_group">
                    <select
                        id="nav_group"
                        value={data.group}
                        onChange={(e) => setData('group', e.target.value as 'primary' | 'footer')}
                        className={inputClasses}
                    >
                        <option value="primary">Header</option>
                        <option value="footer">Footer</option>
                    </select>
                </Field>
                <div className="flex flex-col justify-center gap-2 text-sm">
                    <label className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            checked={data.is_external}
                            onChange={(e) => setData('is_external', e.target.checked)}
                            className="h-4 w-4 rounded border-divider accent-accent"
                        />
                        External
                    </label>
                    <label className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            checked={data.open_in_new_tab}
                            onChange={(e) => setData('open_in_new_tab', e.target.checked)}
                            className="h-4 w-4 rounded border-divider accent-accent"
                        />
                        New tab
                    </label>
                </div>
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

            <div className="mt-8 flex flex-col gap-8">
                <GroupList
                    title="Header"
                    description="Primary navigation, shown on every public page."
                    items={primary}
                    onEdit={edit}
                    onDestroy={destroy}
                    onToggle={toggleActive}
                    onMove={move}
                />
                <GroupList
                    title="Footer"
                    description="Additional links shown in the footer's Studio column."
                    items={footer}
                    onEdit={edit}
                    onDestroy={destroy}
                    onToggle={toggleActive}
                    onMove={move}
                />
            </div>
        </PortalLayout>
    );
}
