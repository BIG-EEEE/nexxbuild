import { Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { BlogPostCard } from '@/components/marketing/BlogPostCard';
import { type Paginated, type Post, type PostCategory } from '@/types/models';

export default function BlogCategory({
    seo,
    category,
    posts,
}: {
    seo: { title: string; description: string; path: string };
    category: PostCategory;
    posts: Paginated<Post>;
}) {
    return (
        <PublicLayout>
            <Seo title={seo.title} description={seo.description} path={seo.path} />

            <section className="mx-auto w-full px-5 pb-8 pt-16 sm:px-6 lg:max-w-[85vw] lg:pt-24">
                <Link
                    href="/blog"
                    className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                >
                    <ArrowLeft size={14} />
                    Blog
                </Link>
                <Reveal delay={60}>
                    <span className="mt-5 block text-xs font-medium uppercase tracking-wider text-accent">
                        Category
                    </span>
                    <h1 className="mt-1.5 font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        {category.name}
                    </h1>
                </Reveal>
                {category.description && (
                    <Reveal delay={100}>
                        <p className="mt-4 max-w-lg text-lg leading-relaxed text-muted">
                            {category.description}
                        </p>
                    </Reveal>
                )}
            </section>

            <div className="mx-auto w-full px-5 py-12 sm:px-6 lg:max-w-[85vw] lg:px-8 lg:py-16">
                {posts.data.length === 0 && (
                    <p className="py-16 text-center text-sm text-muted">No published articles here yet.</p>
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
