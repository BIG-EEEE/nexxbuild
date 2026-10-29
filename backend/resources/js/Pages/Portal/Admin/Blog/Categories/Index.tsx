import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Pencil, Trash2 } from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { SlugField } from '@/components/ui/slug-field';
import { type PostCategory } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

function EditDialog({
    category,
    onOpenChange,
}: {
    category: PostCategory | null;
    onOpenChange: (open: boolean) => void;
}) {
    const { data, setData, put, processing, errors, reset } = useForm({
        name: '',
        slug: '',
        description: '',
        seo: { title: '', description: '' },
    });

    useEffect(() => {
        if (category) {
            setData({
                name: category.name,
                slug: category.slug,
                description: category.description ?? '',
                seo: {
                    title: category.seo?.title ?? '',
                    description: category.seo?.description ?? '',
                },
            });
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [category]);

    function submit(e: FormEvent) {
        e.preventDefault();
        if (!category) return;
        put(`/portal/admin/blog/categories/${category.slug}`, {
            onSuccess: () => {
                reset();
                onOpenChange(false);
            },
        });
    }

    return (
        <Dialog open={category !== null} onOpenChange={onOpenChange}>
            <DialogContent size="sm">
                <DialogHeader>
                    <DialogTitle>Edit category</DialogTitle>
                </DialogHeader>
                <form onSubmit={submit} className="flex flex-col gap-4">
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
                    <Field label="Description" htmlFor="cat_description" error={errors.description}>
                        <textarea
                            id="cat_description"
                            rows={3}
                            className={`${inputClasses} resize-none`}
                            value={data.description}
                            onChange={(e) => setData('description', e.target.value)}
                        />
                    </Field>
                    <Field label="SEO title (optional)" htmlFor="cat_seo_title" error={errors['seo.title']}>
                        <Input
                            id="cat_seo_title"
                            className={inputClasses}
                            value={data.seo.title}
                            onChange={(e) => setData('seo', { ...data.seo, title: e.target.value })}
                        />
                    </Field>
                    <Field
                        label="SEO description (optional)"
                        htmlFor="cat_seo_description"
                        error={errors['seo.description']}
                    >
                        <textarea
                            id="cat_seo_description"
                            rows={2}
                            className={`${inputClasses} resize-none`}
                            value={data.seo.description}
                            onChange={(e) => setData('seo', { ...data.seo, description: e.target.value })}
                        />
                    </Field>
                    <div className="mt-1 flex justify-end">
                        <Button type="submit" disabled={processing}>
                            Save changes
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function CategoriesIndex({
    categories,
}: {
    categories: (PostCategory & { posts_count: number })[];
}) {
    const [editing, setEditing] = useState<PostCategory | null>(null);
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        slug: '',
        description: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/admin/blog/categories', { onSuccess: () => reset() });
    }

    function destroy(category: PostCategory) {
        if (!confirm(`Delete "${category.name}"? Posts in this category keep their content but lose it.`))
            return;
        router.delete(`/portal/admin/blog/categories/${category.slug}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/blog"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Blog
            </Link>
            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">Categories</h1>
            <p className="mt-1 text-sm text-muted">The single editorial topic each post belongs to.</p>

            <form onSubmit={submit} className="neu mt-8 grid gap-4 rounded-[16px] p-6 sm:grid-cols-4">
                <Field label="Name" htmlFor="name" error={errors.name}>
                    <Input
                        id="name"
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
                />
                <Field label="Description (optional)" htmlFor="description" error={errors.description}>
                    <Input
                        id="description"
                        className={inputClasses}
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                    />
                </Field>
                <div className="flex items-end">
                    <Button type="submit" disabled={processing} className="w-full justify-center">
                        Add
                    </Button>
                </div>
            </form>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {categories.length === 0 && <p className="p-6 text-sm text-muted">No categories yet.</p>}
                {categories.map((category) => (
                    <div
                        key={category.id}
                        role="button"
                        tabIndex={0}
                        onClick={() => setEditing(category)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                setEditing(category);
                            }
                        }}
                        className="flex cursor-pointer items-center justify-between gap-4 p-4 transition-colors hover:bg-canvas"
                    >
                        <div>
                            <p className="font-medium text-ink">{category.name}</p>
                            <p className="text-xs text-dim">
                                {category.posts_count} post{category.posts_count === 1 ? '' : 's'}
                            </p>
                        </div>
                        <div className="flex items-center gap-1">
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    setEditing(category);
                                }}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-ink"
                                aria-label={`Edit ${category.name}`}
                            >
                                <Pencil size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    destroy(category);
                                }}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Delete ${category.name}`}
                            >
                                <Trash2 size={15} />
                            </button>
                        </div>
                    </div>
                ))}
            </div>

            <EditDialog
                key={editing?.id ?? 'closed'}
                category={editing}
                onOpenChange={(open) => !open && setEditing(null)}
            />
        </PortalLayout>
    );
}
