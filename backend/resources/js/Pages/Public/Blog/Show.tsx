import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Eye } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Button } from '@/components/ui/button';
import { BlockRenderer } from '@/components/blog/BlockRenderer';
import { SocialShare } from '@/components/blog/SocialShare';
import { TableOfContents } from '@/components/blog/TableOfContents';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { StructuredData } from '@/components/marketing/StructuredData';
import { formatBlogDate } from '@/lib/formatBlogDate';
import { type FaqData } from '@/types/blocks';
import { type Post, type SiteSetting } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
function initials(name: string): string {
    return name
        .split(' ')
        .map((part) => part[0])
        .filter(Boolean)
        .slice(0, 2)
        .join('')
        .toUpperCase();
}

type NavPost = { slug: string; title: string };

export default function BlogShow({
    seo,
    post,
    related,
    previous,
    next,
    isPreview,
}: {
    seo: {
        title: string;
        description: string | null;
        path: string;
        canonical: string | null;
        image: string | null;
        robots: string;
    };
    post: Post;
    related: Post[];
    previous: NavPost | null;
    next: NavPost | null;
    isPreview?: boolean;
}) {
    const { siteSettings } = usePage<{ siteSettings: SiteSetting }>().props;
    const origin = typeof window !== 'undefined' ? window.location.origin : '';

    // FAQPage structured data (M13.1 §12) — only emitted when the article
    // actually authored an FAQ block; never synthesized from other content.
    const faqItems = post.content
        .filter((block) => block.type === 'faq')
        .flatMap((block) => (block.data as FaqData).items);

    return (
        <PublicLayout>
            <Seo
                title={seo.title}
                description={seo.description}
                path={seo.path}
                canonical={seo.canonical}
                image={seo.image}
                robots={isPreview ? 'noindex,nofollow' : seo.robots}
                ogType="article"
            />
            {!isPreview && (
                <StructuredData
                    data={{
                        '@type': 'BlogPosting',
                        headline: post.title,
                        description: post.excerpt,
                        image: post.featured_image ? `${origin}${post.featured_image}` : undefined,
                        datePublished: post.published_at,
                        dateModified: post.updated_at,
                        author: post.author ? { '@type': 'Person', name: post.author.name } : undefined,
                        publisher: { '@type': 'Organization', name: siteSettings.brand_name },
                        mainEntityOfPage: `${origin}/blog/${post.slug}`,
                    }}
                />
            )}
            {!isPreview && (
                <StructuredData
                    data={{
                        '@type': 'BreadcrumbList',
                        itemListElement: [
                            { '@type': 'ListItem', position: 1, name: 'Blog', item: `${origin}/blog` },
                            {
                                '@type': 'ListItem',
                                position: 2,
                                name: post.title,
                                item: `${origin}/blog/${post.slug}`,
                            },
                        ],
                    }}
                />
            )}
            {!isPreview && faqItems.length > 0 && (
                <StructuredData
                    data={{
                        '@type': 'FAQPage',
                        mainEntity: faqItems.map((item) => ({
                            '@type': 'Question',
                            name: item.question,
                            acceptedAnswer: { '@type': 'Answer', text: item.answer },
                        })),
                    }}
                />
            )}

            {isPreview && (
                <div className="sticky top-0 z-40 flex items-center justify-center gap-2 bg-accent px-4 py-2 text-sm font-medium text-accent-ink">
                    <Eye size={14} />
                    Preview — this is not the live public page.
                </div>
            )}

            <article className="mx-auto w-full px-5 pb-24 pt-12 sm:px-6 lg:pt-20">
                <div className="mx-auto max-w-[68ch]">
                    <Link
                        href="/blog"
                        className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                    >
                        <ArrowLeft size={14} />
                        Blog
                    </Link>

                    <Reveal className="mt-6">
                        {post.category && (
                            <Link
                                href={`/blog/category/${post.category.slug}`}
                                className="text-xs font-medium uppercase tracking-wider text-accent hover:underline"
                            >
                                {post.category.name}
                            </Link>
                        )}
                        <h1 className="mt-2 text-balance font-display text-3xl font-semibold tracking-tight sm:text-4xl lg:text-5xl">
                            {post.title}
                        </h1>
                        <div className="mt-5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
                            {post.author?.slug ? (
                                <Link
                                    href={`/blog/author/${post.author.slug}`}
                                    className="font-medium text-ink hover:underline"
                                >
                                    {post.author.name}
                                </Link>
                            ) : post.author ? (
                                <span className="font-medium text-ink">{post.author.name}</span>
                            ) : null}
                            {post.published_at && (
                                <>
                                    <span aria-hidden="true">·</span>
                                    <time dateTime={post.published_at}>
                                        {formatBlogDate(post.published_at)}
                                    </time>
                                </>
                            )}
                            <span aria-hidden="true">·</span>
                            <span>{post.reading_time} min read</span>
                        </div>
                        <div className="mt-5">
                            <SocialShare url={`${origin}/blog/${post.slug}`} title={post.title} />
                        </div>
                    </Reveal>
                </div>

                {post.featured_image && (
                    <Reveal delay={80} className="mx-auto mt-10 max-w-4xl">
                        <div className="aspect-[16/9] w-full overflow-hidden rounded-[20px] bg-surface">
                            <ResponsiveImage
                                sizes="(min-width: 1024px) 896px, 100vw"
                                src={post.featured_image}
                                alt={post.featured_image_alt ?? ''}
                                loading="eager"
                                className="h-full w-full object-cover"
                            />
                        </div>
                    </Reveal>
                )}

                <div className="mx-auto mt-10 grid max-w-5xl grid-cols-1 gap-10 lg:grid-cols-[200px_1fr]">
                    <div className="hidden lg:block">
                        <TableOfContents blocks={post.content} />
                    </div>

                    <Reveal delay={120} className="max-w-[68ch]">
                        <BlockRenderer blocks={post.content} />

                        {post.tags && post.tags.length > 0 && (
                            <div className="mt-10 flex flex-wrap gap-2 border-t border-divider pt-6">
                                {post.tags.map((tag) => (
                                    <Link
                                        key={tag.slug}
                                        href={`/blog/tag/${tag.slug}`}
                                        className="rounded-full border border-divider px-3 py-1 text-xs text-muted hover:text-ink"
                                    >
                                        #{tag.name}
                                    </Link>
                                ))}
                            </div>
                        )}

                        <div className="mt-10 rounded-[16px] border border-divider bg-surface p-6 text-center sm:p-8">
                            <p className="font-display text-lg font-semibold tracking-tight">
                                Have a project like this in mind?
                            </p>
                            <p className="mt-1.5 text-sm text-muted">
                                Tell us what you&apos;re building — we&apos;ll point you in the right
                                direction.
                            </p>
                            <Button asChild className="mt-5">
                                <Link href="/contact">Start a project</Link>
                            </Button>
                        </div>

                        {post.author?.bio && (
                            <div className="mt-10 flex items-start gap-4 rounded-[16px] border border-divider bg-surface p-6">
                                <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-accent/10 font-display text-sm font-semibold text-accent">
                                    {initials(post.author.name)}
                                </div>
                                <div>
                                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                        Written by
                                    </p>
                                    {post.author.slug ? (
                                        <Link
                                            href={`/blog/author/${post.author.slug}`}
                                            className="mt-1 block font-display text-base font-semibold tracking-tight text-ink hover:underline"
                                        >
                                            {post.author.name}
                                        </Link>
                                    ) : (
                                        <p className="mt-1 font-display text-base font-semibold tracking-tight text-ink">
                                            {post.author.name}
                                        </p>
                                    )}
                                    <p className="mt-1.5 text-sm leading-relaxed text-muted">
                                        {post.author.bio}
                                    </p>
                                </div>
                            </div>
                        )}
                    </Reveal>
                </div>

                {(previous || next) && (
                    <div className="mx-auto mt-12 grid max-w-[68ch] grid-cols-1 gap-4 border-t border-divider pt-8 sm:grid-cols-2">
                        {previous && (
                            <Link href={`/blog/${previous.slug}`} className="group flex flex-col">
                                <span className="inline-flex items-center gap-1.5 text-xs text-dim">
                                    <ArrowLeft size={12} />
                                    Previous
                                </span>
                                <span className="mt-1 font-medium text-ink group-hover:underline">
                                    {previous.title}
                                </span>
                            </Link>
                        )}
                        {next && (
                            <Link
                                href={`/blog/${next.slug}`}
                                className="group flex flex-col sm:items-end sm:text-right"
                            >
                                <span className="inline-flex items-center gap-1.5 text-xs text-dim">
                                    Next
                                    <ArrowRight size={12} />
                                </span>
                                <span className="mt-1 font-medium text-ink group-hover:underline">
                                    {next.title}
                                </span>
                            </Link>
                        )}
                    </div>
                )}

                {related.length > 0 && (
                    <div className="mx-auto mt-16 max-w-5xl border-t border-divider pt-12">
                        <h2 className="font-display text-xl font-semibold tracking-tight">Related reading</h2>
                        <div className="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-3">
                            {related.map((item) => (
                                <Link key={item.slug} href={`/blog/${item.slug}`} className="group">
                                    <div className="aspect-[16/10] w-full overflow-hidden rounded-[14px] bg-surface">
                                        {item.featured_image ? (
                                            <ResponsiveImage
                                                sizes="(min-width: 640px) 33vw, 100vw"
                                                src={item.featured_image}
                                                alt={item.featured_image_alt ?? ''}
                                                loading="lazy"
                                                className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                            />
                                        ) : (
                                            <div className="h-full w-full bg-gradient-to-br from-surface to-canvas" />
                                        )}
                                    </div>
                                    <p className="mt-3 line-clamp-2 font-medium text-ink group-hover:underline">
                                        {item.title}
                                    </p>
                                </Link>
                            ))}
                        </div>
                    </div>
                )}
            </article>
        </PublicLayout>
    );
}
