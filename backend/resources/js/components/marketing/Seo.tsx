import { Head, usePage } from '@inertiajs/react';
import { type SiteSetting } from '@/types/models';

/**
 * Brand name, default description, and default OG image now come from the
 * Super Admin-managed SiteSetting (M6 §9/§16) rather than a hardcoded
 * constant — a `title`/`image` prop from a specific page's own SEO record
 * (services/projects) still wins when present.
 */
export function Seo({
    title,
    description,
    path = '',
    canonical: canonicalOverride,
    image,
    robots,
    ogType = 'website',
}: {
    title?: string | null;
    description?: string | null;
    path?: string;
    canonical?: string | null;
    image?: string | null;
    robots?: string;
    ogType?: 'website' | 'article';
}) {
    const { siteSettings } = usePage<{ siteSettings: SiteSetting }>().props;
    const siteName = siteSettings.brand_name;
    const resolvedTitle = title || siteSettings.seo_default_title || siteName;
    const resolvedDescription = description || siteSettings.seo_default_description || '';
    const baseRobots = robots || siteSettings.seo_robots_default || 'index,follow';
    // Same rule as App\Support\Seo\ServerSeo::withPreviewDirectives, so the tag doesn't change on hydration.
    const resolvedRobots =
        baseRobots.includes('noindex') || baseRobots.includes('max-')
            ? baseRobots
            : `${baseRobots},max-image-preview:large,max-snippet:-1,max-video-preview:-1`;
    const resolvedImage = image || siteSettings.seo_default_og_image;

    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const canonical = canonicalOverride ?? `${origin}${path}`;
    const fullTitle = resolvedTitle === siteName ? siteName : `${resolvedTitle} · ${siteName}`;
    const ogImage = resolvedImage ? `${origin}${resolvedImage}` : null;

    return (
        <Head title={resolvedTitle}>
            <meta name="description" content={resolvedDescription} />
            <link rel="canonical" href={canonical} />
            <meta name="robots" content={resolvedRobots} />
            <meta property="og:type" content={ogType} />
            <meta property="og:site_name" content={siteName} />
            <meta property="og:title" content={fullTitle} />
            <meta property="og:description" content={resolvedDescription} />
            <meta property="og:url" content={canonical} />
            {ogImage && <meta property="og:image" content={ogImage} />}
            <meta name="twitter:card" content={ogImage ? 'summary_large_image' : 'summary'} />
            <meta name="twitter:title" content={fullTitle} />
            <meta name="twitter:description" content={resolvedDescription} />
            {ogImage && <meta name="twitter:image" content={ogImage} />}
        </Head>
    );
}
