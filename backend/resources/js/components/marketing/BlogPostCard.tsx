import { Link } from '@inertiajs/react';
import { formatBlogDate } from '@/lib/formatBlogDate';
import { type Post } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
export function BlogPostCard({ post }: { post: Post }) {
    return (
        <Link href={`/blog/${post.slug}`} className="group flex h-full flex-col">
            <div className="aspect-[16/10] w-full overflow-hidden rounded-[16px] bg-surface">
                {post.featured_image ? (
                    <ResponsiveImage
                        sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                        src={post.featured_image}
                        alt={post.featured_image_alt ?? ''}
                        loading="lazy"
                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                    />
                ) : (
                    <div className="h-full w-full bg-gradient-to-br from-surface to-canvas" />
                )}
            </div>
            <div className="mt-4 flex flex-1 flex-col">
                {post.category && (
                    <span className="text-xs font-medium uppercase tracking-wider text-accent">
                        {post.category.name}
                    </span>
                )}
                <h3 className="mt-1.5 line-clamp-2 font-display text-base font-semibold tracking-tight text-ink sm:line-clamp-3 sm:text-lg">
                    {post.title}
                </h3>
                {post.excerpt && <p className="mt-1.5 line-clamp-2 text-sm text-muted">{post.excerpt}</p>}
                <p className="mt-3 text-xs text-dim">
                    {post.published_at && formatBlogDate(post.published_at)}
                    {' · '}
                    {post.reading_time} min read
                </p>
            </div>
        </Link>
    );
}
