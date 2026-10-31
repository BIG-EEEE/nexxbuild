import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { SlugField } from '@/components/ui/slug-field';
import { Input } from '@/components/ui/input';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { MediaPicker } from '@/components/media/MediaPicker';
import { BlockCanvas } from '@/components/blog/editor/BlockCanvas';
import { BLOCK_EDITORS } from '@/components/blog/editor/BlockFields';
import { BLOCK_CATALOG_BY_TYPE, newBlock } from '@/lib/blockCatalog';
import { type Block, type BlockType } from '@/types/blocks';
import { type Post, type PostCategory, type PostTag } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type AdminPost = Post & { tags?: PostTag[] };
type EntityOption = { id: number; slug: string; name: string };
type MinimalTestimonial = { id: number; name: string };

function toDatetimeLocal(value: string | null): string {
    if (!value) return '';
    const date = new Date(value);
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export default function PostForm({
    post,
    categories,
    tags,
    authors,
    services,
    projects,
    products,
    testimonials,
    forms,
}: {
    post?: AdminPost;
    categories: PostCategory[];
    tags: PostTag[];
    authors: { id: number; name: string }[];
    services: EntityOption[];
    projects: EntityOption[];
    products: EntityOption[];
    testimonials: MinimalTestimonial[];
    forms: { id: number; name: string }[];
}) {
    const isEdit = Boolean(post);

    const {
        data,
        setData,
        post: submitPost,
        put,
        processing,
        errors,
    } = useForm({
        title: post?.title ?? '',
        slug: post?.slug ?? '',
        excerpt: post?.excerpt ?? '',
        content: (post?.content ?? []) as Block[],
        post_category_id: post?.post_category_id ?? ('' as number | ''),
        author_id: post?.author_id ?? ('' as number | ''),
        tag_ids: post?.tags?.map((t) => t.id) ?? ([] as number[]),
        featured_image: post?.featured_image ?? '',
        featured_image_alt: post?.featured_image_alt ?? '',
        status: post?.status ?? 'draft',
        published_at: toDatetimeLocal(post?.published_at ?? null),
        is_featured: post?.is_featured ?? false,
        seo: {
            title: post?.seo?.title ?? '',
            description: post?.seo?.description ?? '',
            canonical_url: post?.seo?.canonical_url ?? '',
            og_image: post?.seo?.og_image ?? '',
            robots: post?.seo?.robots ?? '',
        },
    });

    const [sidebarTab, setSidebarTab] = useState<'post' | 'block'>('post');
    const [sidebarSelection, setSidebarSelection] = useState<string | null>(null);

    function submit(e: FormEvent) {
        e.preventDefault();

        if (isEdit && post) {
            put(`/portal/admin/blog/posts/${post.slug}`);
        } else {
            submitPost('/portal/admin/blog/posts');
        }
    }

    function toggleTag(id: number) {
        setData(
            'tag_ids',
            data.tag_ids.includes(id) ? data.tag_ids.filter((t) => t !== id) : [...data.tag_ids, id],
        );
    }

    function addBlock(type: BlockType) {
        const block = newBlock(type);
        setData('content', [...data.content, block]);
        setSidebarSelection(block.id);
        setSidebarTab('block');
    }

    function updateBlock(id: string, newData: Block['data']) {
        setData(
            'content',
            data.content.map((b) => (b.id === id ? { ...b, data: newData } : b)),
        );
    }

    function moveBlock(id: string, direction: 'up' | 'down') {
        const index = data.content.findIndex((b) => b.id === id);
        const swapWith = direction === 'up' ? index - 1 : index + 1;
        if (index === -1 || swapWith < 0 || swapWith >= data.content.length) return;
        const next = [...data.content];
        [next[index], next[swapWith]] = [next[swapWith], next[index]];
        setData('content', next);
    }

    function duplicateBlock(id: string) {
        const index = data.content.findIndex((b) => b.id === id);
        if (index === -1) return;
        const clone: Block = { ...data.content[index], id: crypto.randomUUID() };
        const next = [...data.content];
        next.splice(index + 1, 0, clone);
        setData('content', next);
    }

    function deleteBlock(id: string) {
        setData(
            'content',
            data.content.filter((b) => b.id !== id),
        );
        if (sidebarSelection === id) setSidebarSelection(null);
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/blog/posts"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Posts
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">
                    {isEdit ? `Edit ${post?.title}` : 'New post'}
                </h1>
                <div className="flex items-center gap-4">
                    {isEdit && post && (
                        <a
                            href={`/portal/admin/blog/posts/${post.slug}/preview`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1.5 text-sm text-accent hover:underline"
                        >
                            Preview
                            <ExternalLink size={13} />
                        </a>
                    )}
                    <Button type="submit" form="post-form" disabled={processing}>
                        {isEdit ? 'Save changes' : 'Create post'}
                    </Button>
                </div>
            </div>

            <form
                id="post-form"
                onSubmit={submit}
                className="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_380px] lg:items-start"
            >
                <div>
                    <Field label="Title" htmlFor="title" error={errors.title}>
                        <Input
                            id="title"
                            className={inputClasses}
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                            placeholder="Article title"
                        />
                    </Field>

                    <div className="mt-6">
                        <BlockCanvas
                            blocks={data.content}
                            selectedId={sidebarSelection}
                            onSelect={(id) => {
                                setSidebarSelection(id);
                                setSidebarTab('block');
                            }}
                            onMove={moveBlock}
                            onDuplicate={duplicateBlock}
                            onDelete={deleteBlock}
                            onAdd={addBlock}
                        />
                        {errors.content && <p className="mt-3 text-sm text-red-500">{errors.content}</p>}
                    </div>
                </div>

                <aside className="lg:sticky lg:top-6">
                    <Tabs value={sidebarTab} onValueChange={(v) => setSidebarTab(v as 'post' | 'block')}>
                        <TabsList>
                            <TabsTrigger value="post">Post</TabsTrigger>
                            <TabsTrigger value="block">Block</TabsTrigger>
                        </TabsList>

                        <TabsContent value="post" className="mt-6 flex flex-col gap-7">
                            <div className="flex flex-col gap-5">
                                <SlugField
                                    source={data.title}
                                    value={data.slug}
                                    onChange={(slug) => setData('slug', slug)}
                                    error={errors.slug}
                                />
                                <Field label="Excerpt" htmlFor="excerpt" error={errors.excerpt}>
                                    <textarea
                                        id="excerpt"
                                        rows={3}
                                        maxLength={300}
                                        className={`${inputClasses} resize-none`}
                                        value={data.excerpt}
                                        onChange={(e) => setData('excerpt', e.target.value)}
                                        placeholder="Leave blank to auto-generate from the content."
                                    />
                                </Field>
                                <Field label="Status" htmlFor="status" error={errors.status}>
                                    <select
                                        id="status"
                                        className={inputClasses}
                                        value={data.status}
                                        onChange={(e) =>
                                            setData('status', e.target.value as 'draft' | 'published')
                                        }
                                    >
                                        <option value="draft">Draft</option>
                                        <option value="published">Published</option>
                                    </select>
                                </Field>
                                {data.status === 'published' && (
                                    <Field
                                        label="Publish date"
                                        htmlFor="published_at"
                                        error={errors.published_at}
                                    >
                                        <Input
                                            id="published_at"
                                            type="datetime-local"
                                            className={inputClasses}
                                            value={data.published_at}
                                            onChange={(e) => setData('published_at', e.target.value)}
                                        />
                                        <p className="text-xs text-dim">
                                            Leave blank to publish immediately. A future date keeps this
                                            private until then.
                                        </p>
                                    </Field>
                                )}
                                <Field
                                    label="Category"
                                    htmlFor="post_category_id"
                                    error={errors.post_category_id}
                                >
                                    <select
                                        id="post_category_id"
                                        className={inputClasses}
                                        value={data.post_category_id}
                                        onChange={(e) =>
                                            setData(
                                                'post_category_id',
                                                e.target.value ? Number(e.target.value) : '',
                                            )
                                        }
                                    >
                                        <option value="">No category</option>
                                        {categories.map((c) => (
                                            <option key={c.id} value={c.id}>
                                                {c.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field label="Author" htmlFor="author_id" error={errors.author_id}>
                                    <select
                                        id="author_id"
                                        className={inputClasses}
                                        value={data.author_id}
                                        onChange={(e) =>
                                            setData('author_id', e.target.value ? Number(e.target.value) : '')
                                        }
                                    >
                                        <option value="">Select an author</option>
                                        {authors.map((a) => (
                                            <option key={a.id} value={a.id}>
                                                {a.name}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <div>
                                    <p className="mb-2 text-sm font-medium text-ink">Tags</p>
                                    {tags.length === 0 && (
                                        <p className="text-sm text-muted">
                                            No tags yet — create some from Blog → Tags.
                                        </p>
                                    )}
                                    <div className="flex flex-wrap gap-2">
                                        {tags.map((tag) => {
                                            const active = data.tag_ids.includes(tag.id);
                                            return (
                                                <button
                                                    key={tag.id}
                                                    type="button"
                                                    onClick={() => toggleTag(tag.id)}
                                                    className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                                                        active
                                                            ? 'border-accent bg-accent/10 text-accent'
                                                            : 'border-divider text-dim hover:text-ink'
                                                    }`}
                                                >
                                                    {tag.name}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>
                                <MediaPicker
                                    label="Featured image"
                                    value={data.featured_image}
                                    onChange={(path) => setData('featured_image', path)}
                                    error={errors.featured_image}
                                />
                                <Field
                                    label="Featured image alt text"
                                    htmlFor="featured_image_alt"
                                    error={errors.featured_image_alt}
                                >
                                    <Input
                                        id="featured_image_alt"
                                        className={inputClasses}
                                        value={data.featured_image_alt}
                                        onChange={(e) => setData('featured_image_alt', e.target.value)}
                                    />
                                </Field>
                                <label className="flex items-center gap-2 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        checked={data.is_featured}
                                        onChange={(e) => setData('is_featured', e.target.checked)}
                                    />
                                    Feature this post on the blog index
                                </label>
                            </div>

                            <div className="border-t border-divider pt-6">
                                <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-dim">
                                    SEO
                                </p>
                                <div className="flex flex-col gap-5">
                                    <Field label="SEO title" htmlFor="seo_title" error={errors['seo.title']}>
                                        <Input
                                            id="seo_title"
                                            className={inputClasses}
                                            value={data.seo.title}
                                            onChange={(e) =>
                                                setData('seo', { ...data.seo, title: e.target.value })
                                            }
                                            placeholder={data.title || 'Falls back to the post title'}
                                        />
                                    </Field>
                                    <Field
                                        label="Meta description"
                                        htmlFor="seo_description"
                                        error={errors['seo.description']}
                                    >
                                        <textarea
                                            id="seo_description"
                                            rows={3}
                                            className={`${inputClasses} resize-none`}
                                            value={data.seo.description}
                                            onChange={(e) =>
                                                setData('seo', { ...data.seo, description: e.target.value })
                                            }
                                            placeholder={data.excerpt || 'Falls back to the excerpt'}
                                        />
                                    </Field>
                                    <Field
                                        label="Canonical URL (optional)"
                                        htmlFor="seo_canonical"
                                        error={errors['seo.canonical_url']}
                                    >
                                        <Input
                                            id="seo_canonical"
                                            className={inputClasses}
                                            value={data.seo.canonical_url}
                                            onChange={(e) =>
                                                setData('seo', { ...data.seo, canonical_url: e.target.value })
                                            }
                                        />
                                    </Field>
                                    <div className="rounded-[12px] border border-divider bg-canvas p-3.5">
                                        <p className="truncate text-sm text-accent">
                                            {data.seo.title || data.title || 'Untitled post'}
                                        </p>
                                        <p className="truncate text-xs text-emerald-600 dark:text-emerald-400">
                                            nexxbuild.org/blog/{data.slug || 'article-slug'}
                                        </p>
                                        <p className="mt-0.5 line-clamp-2 text-xs text-dim">
                                            {data.seo.description || data.excerpt || 'No description yet.'}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div className="border-t border-divider pt-6">
                                <p className="mb-4 text-xs font-semibold uppercase tracking-wider text-dim">
                                    Social
                                </p>
                                <MediaPicker
                                    label="Social share image"
                                    value={data.seo.og_image}
                                    onChange={(path) => setData('seo', { ...data.seo, og_image: path })}
                                    error={errors['seo.og_image']}
                                />
                                <p className="mt-2 text-xs text-dim">
                                    Falls back to the featured image if left blank.
                                </p>
                            </div>
                        </TabsContent>

                        <TabsContent value="block" className="mt-6">
                            {!sidebarSelection ? (
                                <p className="rounded-[12px] border border-dashed border-divider p-6 text-center text-sm text-muted">
                                    Select a block on the left to edit it here.
                                </p>
                            ) : (
                                (() => {
                                    const block = data.content.find((b) => b.id === sidebarSelection);
                                    if (!block) return null;
                                    const Editor = BLOCK_EDITORS[block.type];
                                    const entry = BLOCK_CATALOG_BY_TYPE[block.type];

                                    return (
                                        <div>
                                            <div className="mb-5 flex items-center gap-2">
                                                <entry.icon size={15} className="text-accent" />
                                                <p className="font-display text-sm font-semibold tracking-tight">
                                                    {entry.label}
                                                </p>
                                            </div>
                                            <Editor
                                                key={block.id}
                                                data={block.data as never}
                                                onChange={(next: Block['data']) =>
                                                    updateBlock(block.id, next)
                                                }
                                                resources={{
                                                    services,
                                                    projects,
                                                    products,
                                                    testimonials,
                                                    forms,
                                                }}
                                            />
                                        </div>
                                    );
                                })()
                            )}
                        </TabsContent>
                    </Tabs>
                </aside>
            </form>
        </PortalLayout>
    );
}
