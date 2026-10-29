import { useForm, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { SlugField } from '@/components/ui/slug-field';
import { type ProjectCategory } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type AdminCategory = ProjectCategory & { projects_count: number };

export default function ProjectCategoriesIndex({ categories }: { categories: AdminCategory[] }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        slug: '',
        name: '',
        order: 0,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/admin/website/project-categories', { onSuccess: () => reset() });
    }

    function destroy(category: AdminCategory) {
        if (!confirm(`Delete "${category.name}"?`)) return;
        router.delete(`/portal/admin/website/project-categories/${category.id}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Project categories</h1>
            <p className="mt-1 text-sm text-muted">Drives the /work filter pills.</p>

            <form onSubmit={submit} className="neu mt-8 grid gap-4 rounded-[16px] p-6 sm:grid-cols-4">
                <Field label="Name" htmlFor="cat_name" error={errors.name}>
                    <Input
                        id="cat_name"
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
                    htmlFor="cat_slug"
                />
                <Field label="Order" htmlFor="cat_order" error={errors.order}>
                    <Input
                        id="cat_order"
                        type="number"
                        className={inputClasses}
                        value={data.order}
                        onChange={(e) => setData('order', Number(e.target.value))}
                    />
                </Field>
                <div className="flex items-end">
                    <Button type="submit" disabled={processing} className="w-full justify-center">
                        Add
                    </Button>
                </div>
            </form>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {categories.map((category) => (
                    <div key={category.id} className="flex items-center justify-between gap-4 p-4">
                        <div className="flex items-center gap-3">
                            <span className="font-medium">{category.name}</span>
                            <span className="text-xs text-dim">{category.projects_count} projects</span>
                        </div>
                        <button
                            type="button"
                            onClick={() => destroy(category)}
                            className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                            aria-label={`Delete ${category.name}`}
                        >
                            <Trash2 size={15} />
                        </button>
                    </div>
                ))}
            </div>
        </PortalLayout>
    );
}
