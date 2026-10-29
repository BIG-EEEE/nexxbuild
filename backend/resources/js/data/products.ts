/**
 * The homepage's "We build our own tools" teaser — narrative/status content for tools KMD builds and
 * ships, not the transactional catalog. Distinct from the real `Product` DB model (app/Models/Product.php)
 * that powers /shop's cart/checkout flow: some of these tools (KMD Docs Pro, KMD Auth) are WordPress
 * plugins distributed outside this site's own cart, so they don't carry a price/purchase flow here —
 * Cadence is the one entry that's also a real, buyable /shop listing. Status is honest, not a marketing
 * claim; "in-development" never renders a purchase affordance.
 */
export interface Product {
    slug: string;
    name: string;
    tagline: string;
    description: string;
    status: 'in-development' | 'shipped';
    href?: string;
    // Drives the "Related products" cross-link on a service detail page
    // (M3 §19) without a real products DB table — that's M5's job.
    relatedServiceSlugs: string[];
}

export const products: Product[] = [
    {
        slug: 'cadence',
        name: 'Cadence',
        tagline: 'A WooCommerce administration and management platform.',
        description:
            'Built for stores that have outgrown the default WooCommerce admin — real administration tooling, not another plugin bolted on top.',
        status: 'shipped',
        href: '/shop/cadence',
        relatedServiceSlugs: ['e-commerce', 'products-software'],
    },
    {
        slug: 'kmd-docs-pro',
        name: 'KMD Docs Pro',
        tagline: 'A self-hosted documentation platform for WordPress.',
        description:
            'Built from the ground up as a WordPress plugin — no third-party hosted docs service, no vendor lock-in, just documentation that lives on the site it documents.',
        status: 'shipped',
        relatedServiceSlugs: ['wordpress-engineering', 'products-software'],
    },
    {
        slug: 'kmd-auth',
        name: 'KMD Auth',
        tagline: 'Google Sign-In for Elementor.',
        description:
            'An authentication add-on bringing Google Sign-In to Elementor forms and login flows, without a third-party auth service in the middle.',
        status: 'shipped',
        relatedServiceSlugs: ['wordpress-engineering', 'products-software'],
    },
];
