import { Link, router } from '@inertiajs/react';
import { ArrowLeft, Plus, Star, Trash2 } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { type Paginated, type Post } from '@/types/models';

type AdminPost = Post & {
    category: { id: number; name: string } | null;
    author: { id: number; name: string } | null;
};

function StatusBadge({ post }: { post: AdminPost }) {
    if (post.status === 'draft') {
        return (
            <span className="rounded-full bg-canvas px-2 py-0.5 text-[11px] font-medium text-dim">Draft</span>
        );
    }

    const isScheduled = post.published_at && new Date(post.published_at) > new Date();

    if (isScheduled) {
        return (
            <span className="rounded-full bg-amber-500/10 px-2 py-0.5 text-[11px] font-medium text-amber-500">
                Scheduled
            </span>
        );
    }

    return (
        <span className="rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-medium text-emerald-500">
            Published
        </span>
    );
}

export default function PostsIndex({ posts }: { posts: Paginated<AdminPost> }) {
    function destroy(post: AdminPost) {
        if (!confirm(`Delete "${post.title}"? This cannot be undone.`)) return;
        router.delete(`/portal/admin/blog/posts/${post.slug}`, { preserveScroll: true });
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

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Posts</h1>
                    <p className="mt-1 text-sm text-muted">Draft, scheduled, and published articles.</p>
                </div>
                <Button asChild>
                    <Link href="/portal/admin/blog/posts/create">
                        <Plus size={16} />
                        New post
                    </Link>
                </Button>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {posts.data.length === 0 && (
                    <p className="p-6 text-sm text-muted">
                        No posts yet — write the first one to start the journal.
                    </p>
                )}
                {posts.data.map((post) => (
                    <div key={post.id} className="flex items-start justify-between gap-4 p-5">
                        <Link
                            href={`/portal/admin/blog/posts/${post.slug}/edit`}
                            className="min-w-0 flex-1 transition-opacity hover:opacity-80"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                {post.is_featured && (
                                    <Star size={13} className="shrink-0 fill-accent text-accent" />
                                )}
                                <p className="truncate font-medium text-ink">{post.title}</p>
                                <StatusBadge post={post} />
                            </div>
                            <p className="mt-1 text-xs text-muted">
                                {post.category ? `${post.category.name} · ` : ''}
                                {post.author ? post.author.name : 'No author'}
                                {' · '}
                                {post.reading_time} min read
                            </p>
                        </Link>
                        <span className="shrink-0 text-xs text-dim">
                            {new Date(post.updated_at).toLocaleDateString()}
                        </span>
                        <button
                            type="button"
                            onClick={() => destroy(post)}
                            className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                            aria-label={`Delete ${post.title}`}
                        >
                            <Trash2 size={15} />
                        </button>
                    </div>
                ))}
            </div>

            {posts.last_page > 1 && (
                <div className="mt-8 flex flex-wrap items-center justify-center gap-1.5">
                    {posts.links.map((link, i) => (
                        <button
                            key={i}
                            type="button"
                            disabled={!link.url}
                            onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                            className={`flex h-9 min-w-9 items-center justify-center rounded-full px-2 text-sm transition-colors disabled:opacity-30 ${
                                link.active ? 'bg-accent text-accent-ink' : 'text-muted hover:text-ink'
                            }`}
                        />
                    ))}
                </div>
            )}
        </PortalLayout>
    );
}
