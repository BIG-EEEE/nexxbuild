import { usePage } from '@inertiajs/react';
import PublicLayout from '@/Layouts/PublicLayout';
import { BlockRenderer } from '@/components/blog/BlockRenderer';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { StructuredData } from '@/components/marketing/StructuredData';
import { type FaqData } from '@/types/blocks';
import { type Page as PageModel, type SiteSetting } from '@/types/models';

export default function Page({
    seo,
    page,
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
    page: PageModel;
    isPreview?: boolean;
}) {
    const { siteSettings } = usePage<{ siteSettings: SiteSetting }>().props;
    const origin = typeof window !== 'undefined' ? window.location.origin : '';

    // FAQPage structured data — only emitted when the page actually
    // authored an FAQ block, never synthesized from other content (same
    // rule Blog/Show.tsx follows).
    const faqItems = page.content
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
            />
            {!isPreview && (
                <StructuredData
                    data={{
                        '@type': 'WebPage',
                        name: page.title,
                        description: page.excerpt,
                        image: page.featured_image ? `${origin}${page.featured_image}` : undefined,
                        dateModified: page.updated_at,
                        isPartOf: { '@type': 'WebSite', name: siteSettings.brand_name, url: origin },
                        url: `${origin}/${page.slug}`,
                    }}
                />
            )}
            {!isPreview && (
                <StructuredData
                    data={{
                        '@type': 'BreadcrumbList',
                        itemListElement: [
                            { '@type': 'ListItem', position: 1, name: 'Home', item: origin },
                            {
                                '@type': 'ListItem',
                                position: 2,
                                name: page.title,
                                item: `${origin}/${page.slug}`,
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
                <div className="border-b border-amber-500/30 bg-amber-500/10 px-6 py-2 text-center text-sm text-amber-600 dark:text-amber-400">
                    Preview — this page is {page.status === 'draft' ? 'a draft' : 'not yet live'}, not
                    publicly visible.
                </div>
            )}

            <article className="mx-auto max-w-[85vw] py-16 sm:py-20 lg:max-w-4xl">
                <Reveal>
                    <h1 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                        {page.title}
                    </h1>
                    {page.excerpt && <p className="mt-4 text-lg text-muted">{page.excerpt}</p>}
                </Reveal>

                {page.featured_image && (
                    <Reveal>
                        <img
                            src={page.featured_image}
                            alt={page.featured_image_alt ?? ''}
                            className="mt-10 aspect-video w-full rounded-[16px] object-cover"
                        />
                    </Reveal>
                )}

                <div className="mt-10">
                    <BlockRenderer blocks={page.content} />
                </div>
            </article>
        </PublicLayout>
    );
}
