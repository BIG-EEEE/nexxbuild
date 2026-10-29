import { useForm, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { SlugField } from '@/components/ui/slug-field';
import { type Technology } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const CATEGORIES = ['Build', 'Design', 'Commerce', 'Growth'] as const;

type AdminTechnology = Technology & {
    services_count: number;
    logo_path?: string | null;
    description?: string | null;
    order?: number;
    is_active?: boolean;
};

export default function TechnologiesIndex({ technologies }: { technologies: AdminTechnology[] }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        slug: '',
        name: '',
        icon: '',
        logo_path: '',
        category: 'Build' as (typeof CATEGORIES)[number],
    });

    function toggleActive(technology: AdminTechnology) {
        router.put(
            `/portal/admin/website/technologies/${technology.id}`,
            {
                slug: technology.slug,
                name: technology.name,
                icon: technology.icon,
                category: technology.category,
                logo_path: technology.logo_path,
                description: technology.description,
                order: technology.order ?? 0,
                is_active: !technology.is_active,
            },
            { preserveScroll: true },
        );
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/admin/website/technologies', { onSuccess: () => reset() });
    }

    function destroy(technology: AdminTechnology) {
        if (!confirm(`Delete "${technology.name}"?`)) return;
        router.delete(`/portal/admin/website/technologies/${technology.id}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Technologies</h1>
            <p className="mt-1 text-sm text-muted">
                Drives service technology badges and the homepage capability wall.
            </p>

            <form onSubmit={submit} className="neu mt-8 grid gap-4 rounded-[16px] p-6 sm:grid-cols-3 lg:grid-cols-6">
                <Field label="Name" htmlFor="tech_name" error={errors.name}>
                    <Input
                        id="tech_name"
                        className={inputClasses}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                    />
                </Field>
                <SlugField
                    source={data.name}
                    value={data.slug}
                    onChange={(slug) => setData('slug', slug)}
                    error={errors.slug}
                    htmlFor="tech_slug"
                />
                <Field label="Icon key (simple-icons, optional)" htmlFor="tech_icon" error={errors.icon}>
                    <Input
                        id="tech_icon"
                        className={inputClasses}
                        value={data.icon}
                        onChange={(e) => setData('icon', e.target.value)}
                    />
                </Field>
                <Field label="Logo (path on the website)" htmlFor="tech_logo" error={errors.logo_path}>
                    <Input
                        id="tech_logo"
                        className={inputClasses}
                        value={data.logo_path}
                        onChange={(e) => setData('logo_path', e.target.value)}
                        placeholder="/tech/color/laravel.svg"
                    />
                </Field>
                <Field label="Category" htmlFor="tech_category" error={errors.category}>
                    <select
                        id="tech_category"
                        className={inputClasses}
                        value={data.category}
                        onChange={(e) => setData('category', e.target.value as (typeof CATEGORIES)[number])}
                    >
                        {CATEGORIES.map((c) => (
                            <option key={c} value={c}>
                                {c}
                            </option>
                        ))}
                    </select>
                </Field>
                <div className="flex items-end">
                    <Button type="submit" disabled={processing} className="w-full justify-center">
                        Add
                    </Button>
                </div>
            </form>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {technologies.map((technology) => (
                    <div key={technology.id} className="flex items-center justify-between gap-4 p-4">
                        <div className="flex flex-wrap items-center gap-3">
                            <span className="font-medium">{technology.name}</span>
                            {technology.is_active === false && (
                                <span className="rounded-full border border-divider px-2 py-0.5 text-[11px] text-dim">
                                    Hidden from the website
                                </span>
                            )}
                            {!technology.logo_path && (
                                <span className="text-xs text-dim">No logo: shown as a text chip</span>
                            )}
                            <span className="rounded-full border border-divider px-2 py-0.5 text-[11px] text-dim">
                                {technology.category ?? 'Uncategorized'}
                            </span>
                            <span className="text-xs text-dim">{technology.services_count} services</span>
                        </div>
                        <button
                            type="button"
                            onClick={() => toggleActive(technology)}
                            className="rounded-full border border-divider px-3 py-1 text-xs text-dim hover:text-ink"
                        >
                            {technology.is_active === false ? 'Show on website' : 'Hide from website'}
                        </button>
                        <button
                            type="button"
                            onClick={() => destroy(technology)}
                            className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                            aria-label={`Delete ${technology.name}`}
                        >
                            <Trash2 size={15} />
                        </button>
                    </div>
                ))}
            </div>
        </PortalLayout>
    );
}
