import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, Pencil, Trash2, X } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { SlugField } from '@/components/ui/slug-field';
import { slugify } from '@/lib/slugify';
import { type PostTag } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

function TagRow({ tag }: { tag: PostTag & { posts_count: number } }) {
    const [editing, setEditing] = useState(false);
    const { data, setData, put, processing } = useForm({ name: tag.name, slug: tag.slug });

    function save(e: FormEvent) {
        e.preventDefault();
        put(`/portal/admin/blog/tags/${tag.slug}`, {
            onSuccess: () => setEditing(false),
            preserveScroll: true,
        });
    }

    function destroy() {
        if (!confirm(`Delete "${tag.name}"?`)) return;
        router.delete(`/portal/admin/blog/tags/${tag.slug}`, { preserveScroll: true });
    }

    if (editing) {
        return (
            <form onSubmit={save} className="flex items-center gap-2 p-4">
                <Input
                    autoFocus
                    className={`${inputClasses} w-40`}
                    value={data.name}
                    onChange={(e) => setData({ name: e.target.value, slug: slugify(e.target.value) })}
                    aria-label="Tag name"
                />
                <button
                    type="submit"
                    disabled={processing}
                    className="flex h-8 w-8 items-center justify-center rounded-full text-emerald-500 hover:bg-canvas"
                    aria-label="Save"
                >
                    <Check size={15} />
                </button>
                <button
                    type="button"
                    onClick={() => setEditing(false)}
                    className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas"
                    aria-label="Cancel"
                >
                    <X size={15} />
                </button>
            </form>
        );
    }

    return (
        <div
            role="button"
            tabIndex={0}
            onClick={() => setEditing(true)}
            onKeyDown={(e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    setEditing(true);
                }
            }}
            className="flex cursor-pointer items-center justify-between gap-4 p-4 transition-colors hover:bg-canvas"
        >
            <div>
                <span className="font-medium text-ink">{tag.name}</span>
                <span className="ml-2 text-xs text-dim">
                    {tag.posts_count} post{tag.posts_count === 1 ? '' : 's'}
                </span>
            </div>
            <div className="flex items-center gap-1">
                <button
                    type="button"
                    onClick={(e) => {
                        e.stopPropagation();
                        setEditing(true);
                    }}
                    className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-ink"
                    aria-label={`Edit ${tag.name}`}
                >
                    <Pencil size={14} />
                </button>
                <button
                    type="button"
                    onClick={(e) => {
                        e.stopPropagation();
                        destroy();
                    }}
                    className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                    aria-label={`Delete ${tag.name}`}
                >
                    <Trash2 size={15} />
                </button>
            </div>
        </div>
    );
}

export default function TagsIndex({ tags }: { tags: (PostTag & { posts_count: number })[] }) {
    const { data, setData, post, processing, errors, reset } = useForm({ name: '', slug: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/admin/blog/tags', { onSuccess: () => reset() });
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
            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">Tags</h1>
            <p className="mt-1 text-sm text-muted">Lightweight labels for cross-cutting topics.</p>

            <form onSubmit={submit} className="neu mt-8 grid gap-4 rounded-[16px] p-6 sm:grid-cols-3">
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
                <div className="flex items-end">
                    <Button type="submit" disabled={processing} className="w-full justify-center">
                        Add
                    </Button>
                </div>
            </form>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {tags.length === 0 && <p className="p-6 text-sm text-muted">No tags yet.</p>}
                {tags.map((tag) => (
                    <TagRow key={tag.id} tag={tag} />
                ))}
            </div>
        </PortalLayout>
    );
}
