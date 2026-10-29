import { Link } from '@inertiajs/react';
import { Reveal } from '@/components/marketing/Reveal';
import { BlogPostCard } from '@/components/marketing/BlogPostCard';
import { type Post } from '@/types/models';

/**
 * A restrained homepage teaser (M13 §33) — three real published posts,
 * nothing more. Self-gates to `null` when there are none, the same
 * pattern every other homepage section already follows for its own data,
 * so a fresh install with no articles yet never shows an empty section.
 */
export function JournalShowcase({ posts }: { posts: Post[] }) {
    if (posts.length === 0) return null;

    return (
        <section className="border-t border-divider">
            <div className="mx-auto w-full px-5 py-20 lg:max-w-[85vw] lg:px-8 lg:py-28">
                <Reveal>
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div className="max-w-xl">
                            <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                                From the journal
                            </h2>
                            <p className="mt-3 text-muted">
                                Practical writing on web design, development, and digital strategy.
                            </p>
                        </div>
                        <Link href="/blog" className="text-sm font-medium text-accent hover:underline">
                            Read the journal →
                        </Link>
                    </div>
                </Reveal>

                <div className="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {posts.map((post, i) => (
                        <Reveal key={post.slug} delay={60 + i * 60} className="h-full">
                            <BlogPostCard post={post} />
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    );
}
