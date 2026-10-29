import { Link, router } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { StructuredData } from '@/components/marketing/StructuredData';
import { BlogPostCard } from '@/components/marketing/BlogPostCard';
import { formatBlogDate } from '@/lib/formatBlogDate';
import { type Paginated, type Post, type PostCategory } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
export default function BlogIndex({
    seo,
    featured,
    posts,
    categories,
    activeCategory,
}: {
    seo: { title: string; description: string; path: string };
    featured: Post | null;
    posts: Paginated<Post>;
    categories: (PostCategory & { posts_count: number })[];
    activeCategory: PostCategory | null;
}) {
    const hasAnyPosts = Boolean(featured) || posts.data.length > 0;

    return (
        <PublicLayout>
            <Seo title={seo.title} description={seo.description} path={seo.path} />
            <StructuredData
                data={{
                    '@type': 'Blog',
                    name: 'Kwesi Moore Digital — Blog',
                    url: typeof window !== 'undefined' ? `${window.location.origin}/blog` : '/blog',
                }}
            />

            <section className="mx-auto w-full px-5 pb-8 pt-16 sm:px-6 lg:max-w-[85vw] lg:pt-24">
                <Reveal>
                    <span className="neu-subtle inline-flex items-center gap-1.5 rounded-full bg-canvas px-3 py-1 text-xs font-medium text-accent">
                        <span className="h-1.5 w-1.5 rounded-full bg-accent" />
                        Journal
                    </span>
                </Reveal>
                <Reveal delay={80}>
                    <h1 className="mt-5 font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        Notes on building good digital products.
                    </h1>
                </Reveal>
                <Reveal delay={140}>
                    <p className="mt-4 max-w-lg text-lg leading-relaxed text-muted">
                        Practical writing on web design, development, and digital strategy from the KMD team.
                    </p>
                </Reveal>
            </section>

            {categories.length > 0 && (
                <div className="mx-auto w-full overflow-x-auto px-5 sm:px-6 lg:max-w-[85vw] lg:px-8">
                    <div className="flex w-max items-center gap-2 pb-2">
                        <Link
                            href="/blog"
                            className={`shrink-0 rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                                !activeCategory
                                    ? 'border-accent bg-accent/10 text-accent'
                                    : 'border-divider text-muted hover:text-ink'
                            }`}
                        >
                            All
                        </Link>
                        {categories.map((category) => (
                            <Link
                                key={category.slug}
                                href={`/blog?category=${category.slug}`}
                                className={`shrink-0 rounded-full border px-3.5 py-1.5 text-sm transition-colors ${
                                    activeCategory?.slug === category.slug
                                        ? 'border-accent bg-accent/10 text-accent'
                                        : 'border-divider text-muted hover:text-ink'
                                }`}
                            >
                                {category.name}
                            </Link>
                        ))}
                    </div>
                </div>
            )}

            <div className="mx-auto w-full px-5 py-12 sm:px-6 lg:max-w-[85vw] lg:px-8 lg:py-16">
                {!hasAnyPosts && (
                    <p className="py-16 text-center text-sm text-muted">
                        {activeCategory
                            ? `No published articles in ${activeCategory.name} yet.`
                            : 'No articles published yet — check back soon.'}
                    </p>
                )}

                {featured && !activeCategory && (
                    <Reveal className="mb-14">
                        <Link
                            href={`/blog/${featured.slug}`}
                            className="group grid grid-cols-1 gap-6 lg:grid-cols-2 lg:items-center"
                        >
                            <div className="aspect-[16/10] w-full overflow-hidden rounded-[20px] bg-surface">
                                {featured.featured_image ? (
                                    <ResponsiveImage
                                        sizes="(min-width: 1024px) 50vw, 100vw"
                                        src={featured.featured_image}
                                        alt={featured.featured_image_alt ?? ''}
                                        loading="eager"
                                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    />
                                ) : (
                                    <div className="h-full w-full bg-gradient-to-br from-surface to-canvas" />
                                )}
                            </div>
                            <div>
                                {featured.category && (
                                    <span className="text-xs font-medium uppercase tracking-wider text-accent">
                                        Featured · {featured.category.name}
                                    </span>
                                )}
                                <h2 className="mt-2 flex items-start gap-2 font-display text-2xl font-semibold tracking-tight sm:text-3xl">
                                    <span className="line-clamp-3">{featured.title}</span>
                                    <ArrowUpRight
                                        size={22}
                                        className="mt-1.5 shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                                    />
                                </h2>
                                {featured.excerpt && (
                                    <p className="mt-3 text-base leading-relaxed text-muted">
                                        {featured.excerpt}
                                    </p>
                                )}
                                <p className="mt-4 text-xs text-dim">
                                    {featured.published_at && formatBlogDate(featured.published_at)}
                                    {' · '}
                                    {featured.reading_time} min read
                                </p>
                            </div>
                        </Link>
                    </Reveal>
                )}

                {posts.data.length > 0 && (
                    <div className="grid grid-cols-2 gap-x-5 gap-y-10 sm:gap-x-6 md:grid-cols-3 lg:grid-cols-4">
                        {posts.data.map((post, i) => (
                            <Reveal key={post.slug} delay={Math.min(i * 40, 200)} className="h-full">
                                <BlogPostCard post={post} />
                            </Reveal>
                        ))}
                    </div>
                )}

                {posts.last_page > 1 && (
                    <div className="mt-12 flex flex-wrap items-center justify-center gap-1.5">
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
            </div>
        </PublicLayout>
    );
}
