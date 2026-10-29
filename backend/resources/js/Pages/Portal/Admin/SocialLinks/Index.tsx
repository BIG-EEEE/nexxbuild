import { useForm, router } from '@inertiajs/react';
import { ChevronDown, ChevronUp, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { type SocialLink } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function SocialLinksIndex({ socialLinks }: { socialLinks: SocialLink[] }) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const { data, setData, post, put, processing, errors, reset } = useForm({
        label: '',
        url: '',
        icon: '',
        is_active: true,
        order: socialLinks.length,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (editingId) {
            put(`/portal/admin/settings/social-links/${editingId}`, {
                onSuccess: () => {
                    reset();
                    setEditingId(null);
                },
            });
            return;
        }
        post('/portal/admin/settings/social-links', { onSuccess: () => reset() });
    }

    function edit(link: SocialLink) {
        setEditingId(link.id);
        setData({
            label: link.label,
            url: link.url,
            icon: link.icon ?? '',
            is_active: link.is_active,
            order: link.order,
        });
    }

    function toggleActive(link: SocialLink) {
        router.put(
            `/portal/admin/settings/social-links/${link.id}`,
            {
                label: link.label,
                url: link.url,
                icon: link.icon,
                is_active: !link.is_active,
                order: link.order,
            },
            { preserveScroll: true },
        );
    }

    function destroy(link: SocialLink) {
        if (!confirm(`Remove ${link.label}?`)) return;
        router.delete(`/portal/admin/settings/social-links/${link.id}`, { preserveScroll: true });
    }

    function move(index: number, direction: -1 | 1) {
        const target = index + direction;
        if (target < 0 || target >= socialLinks.length) return;
        const order = socialLinks.map((l) => l.id);
        [order[index], order[target]] = [order[target], order[index]];
        router.post('/portal/admin/settings/social-links-reorder', { order }, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Social links</h1>
            <p className="mt-1 text-sm text-muted">
                Shown in the footer and on the About page — only real, verified profiles.
            </p>

            <form onSubmit={submit} className="neu mt-8 grid gap-4 rounded-[16px] p-6 sm:grid-cols-4">
                <Field label="Label" htmlFor="sl_label" error={errors.label}>
                    <Input
                        id="sl_label"
                        className={inputClasses}
                        value={data.label}
                        onChange={(e) => setData('label', e.target.value)}
                        placeholder="GitHub"
                    />
                </Field>
                <Field label="URL" htmlFor="sl_url" error={errors.url}>
                    <Input
                        id="sl_url"
                        className={inputClasses}
                        value={data.url}
                        onChange={(e) => setData('url', e.target.value)}
                        placeholder="https://github.com/…"
                    />
                </Field>
                <Field label="Icon key (simple-icons, optional)" htmlFor="sl_icon" error={errors.icon}>
                    <Input
                        id="sl_icon"
                        className={inputClasses}
                        value={data.icon}
                        onChange={(e) => setData('icon', e.target.value)}
                        placeholder="github"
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
                {socialLinks.length === 0 && <p className="p-6 text-sm text-muted">No social links yet.</p>}
                {socialLinks.map((link, i) => (
                    <div key={link.id} className="flex items-center justify-between gap-4 p-4">
                        <div className="flex min-w-0 items-center gap-3">
                            <span className="font-medium">{link.label}</span>
                            <span className="truncate text-xs text-dim">{link.url}</span>
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <button
                                type="button"
                                disabled={i === 0}
                                onClick={() => move(i, -1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${link.label} up`}
                            >
                                <ChevronUp size={14} />
                            </button>
                            <button
                                type="button"
                                disabled={i === socialLinks.length - 1}
                                onClick={() => move(i, 1)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas disabled:opacity-30"
                                aria-label={`Move ${link.label} down`}
                            >
                                <ChevronDown size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => toggleActive(link)}
                                className={`rounded-full border px-3 py-1 text-xs transition-colors ${
                                    link.is_active
                                        ? 'border-accent bg-accent/10 text-accent'
                                        : 'border-divider text-dim hover:text-ink'
                                }`}
                            >
                                {link.is_active ? 'Active' : 'Hidden'}
                            </button>
                            <button
                                type="button"
                                onClick={() => edit(link)}
                                className="rounded-full border border-divider px-3 py-1 text-xs text-muted hover:text-ink"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={() => destroy(link)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Delete ${link.label}`}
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
