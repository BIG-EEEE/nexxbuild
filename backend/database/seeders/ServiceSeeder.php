<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\Technology;
use Illuminate\Database\Seeder;

/**
 * The M3 service taxonomy (§6) curated from KMD's real, demonstrable
 * capabilities — not a blind copy of every category a third-party directory
 * lists KMD under. WordPress Development and AI Systems/Automation are the
 * flagship services per M0 §B; in this taxonomy that maps to "Websites &
 * Digital Experiences" and "Custom Systems & Web Applications" (where the
 * automation capability now lives), so those two carry `is_featured`.
 */
class ServiceSeeder extends Seeder
{
    private const SERVICES = [
        [
            'slug' => 'websites-digital-experiences',
            'name' => 'Websites & Digital Experiences',
            'tagline' => 'Custom builds, not theme assembly.',
            'short_description' => 'WordPress and custom frontend websites built for speed, structure and long-term maintainability.',
            'description' => 'Custom WordPress sites, landing pages and business websites built with Elementor Pro where it earns its place, hand-coded where it doesn\'t. Every build starts from the content and the user journey, not a template.',
            'problem' => 'An off-the-shelf theme or page builder left untouched turns into a slow, hard-to-edit site that doesn\'t represent the business well and is painful for the team to update after launch.',
            'outcomes' => [
                'A site your team can actually update',
                'Clean, fast markup — not plugin soup',
                'SEO-ready structure from the first commit',
                'Responsive, UX-focused pages built around real content',
            ],
            'icon' => 'globe',
            'featured_image' => '/images/services/wordpress-development.jpg',
            'is_featured' => true,
            'order' => 0,
            'technologies' => ['wordpress', 'elementor', 'php', 'mysql', 'tailwind-css'],
        ],
        [
            'slug' => 'ecommerce',
            'name' => 'E-commerce',
            'tagline' => 'Stores built to actually sell.',
            'short_description' => 'WooCommerce storefronts and custom commerce builds configured for real transaction volume.',
            'description' => 'WooCommerce storefronts and custom ecommerce builds — product catalogues, checkout flows and payment integration configured for real transaction volume, not a demo store.',
            'problem' => 'Many stores are configured once and never tuned again — a slow checkout, a catalogue structure that fights growth instead of supporting it, and payment gateways nobody has stress-tested.',
            'outcomes' => [
                'Checkout that converts',
                'Inventory and catalogue structure that scales',
                'Payment gateways wired correctly the first time',
                'Performance-tuned storefronts, not default WooCommerce speed',
            ],
            'icon' => 'shopping-cart',
            'featured_image' => '/images/services/woocommerce-ecommerce.jpg',
            'is_featured' => false,
            'order' => 1,
            'technologies' => ['woocommerce', 'wordpress', 'paystack', 'stripe'],
        ],
        [
            'slug' => 'custom-systems',
            'name' => 'Custom Systems & Web Applications',
            'tagline' => 'When WordPress isn\'t the answer.',
            'short_description' => 'Laravel and React applications, dashboards and automation for problems that outgrow a website.',
            'description' => 'Laravel and React applications for products that need real business logic — dashboards, internal tools and client-facing platforms — plus automation that removes repetitive manual work from a workflow instead of adding another dashboard on top of it.',
            'problem' => 'Some problems aren\'t a content problem — they need a real database, role-based access and workflow logic a page builder was never designed to hold, or manual, repetitive work that should be automated instead of repeated.',
            'outcomes' => [
                'A real database, not a page builder pretending to be one',
                'Role-based access built in from day one',
                'Fewer manual, repetitive steps in your workflow',
                'Architecture that survives the second feature request',
            ],
            'icon' => 'layout-dashboard',
            'featured_image' => '/images/services/custom-web-applications.jpg',
            'is_featured' => true,
            'order' => 2,
            'technologies' => ['laravel', 'react', 'typescript', 'mysql', 'automation-apis'],
        ],
        [
            'slug' => 'wordpress-engineering',
            'name' => 'WordPress Engineering',
            'tagline' => 'Custom functionality, not just configuration.',
            'short_description' => 'Custom plugins, integrations and authentication built on WordPress and WooCommerce.',
            'description' => 'Custom plugin development, API integrations, custom post types and authentication flows for WordPress requirements the plugin marketplace doesn\'t cover — the same engineering standard KMD uses to build its own WordPress products.',
            'problem' => 'Plugin marketplaces cover the common case, not the specific one — a business requirement that needs a custom post type, a third-party API wired in properly, or an onboarding flow that feels native instead of bolted on.',
            'outcomes' => [
                'Custom plugins built for the actual requirement, not the closest match',
                'API integrations wired in and tested, not just connected',
                'Authentication and onboarding flows that feel native to the site',
                'Code that survives WordPress and plugin updates',
            ],
            'icon' => 'puzzle',
            'featured_image' => '/images/services/ai-systems-automation.jpg',
            'is_featured' => false,
            'order' => 3,
            'technologies' => ['wordpress', 'php', 'acf', 'woocommerce'],
        ],
        [
            'slug' => 'ui-ux-design',
            'name' => 'UI/UX & Product Design',
            'tagline' => 'Figma to shipped product.',
            'short_description' => 'Interface design that\'s handed off as working code, not a file that gets reinterpreted by whoever builds it.',
            'description' => 'Interface design, design systems and user flows — from Figma to WordPress or a full application build — with design and implementation treated as one workflow instead of a handoff between two teams.',
            'problem' => 'Design and build treated as separate handoffs is where consistency breaks — a Figma file and a live product that quietly drift apart the longer a project runs.',
            'outcomes' => [
                'Design and build stay in sync',
                'A system, not a one-off page',
                'Interfaces built for the people who will actually use them',
                'Responsive design considered from the first frame, not retrofitted',
            ],
            'icon' => 'pen-tool',
            'featured_image' => '/images/services/ui-ux-design.jpg',
            'is_featured' => false,
            'order' => 4,
            'technologies' => ['figma', 'tailwind-css', 'react'],
        ],
        [
            'slug' => 'performance-seo-growth',
            'name' => 'Performance, SEO & Growth Infrastructure',
            'tagline' => 'Fast and findable, not just built.',
            'short_description' => 'Technical SEO, performance optimization and structured content so a finished site can actually be found and used.',
            'description' => 'Rank Math technical SEO implementation, image optimization, caching and minification, and Core Web Vitals awareness built into the site rather than patched on afterward — plus the structured, geo-relevant content search engines need to index a site properly.',
            'problem' => 'A finished website that loads slowly or is invisible to search doesn\'t do its job — and it\'s rarely obvious until traffic and conversions don\'t show up.',
            'outcomes' => [
                'Rank Math technical SEO setup, done properly once',
                'Image optimization, caching and minification as standard',
                'Core Web Vitals considered during build, not patched after',
                'Structured content search engines can actually parse',
            ],
            'icon' => 'gauge',
            'featured_image' => '/images/services/digital-solutions.jpg',
            'is_featured' => false,
            'order' => 5,
            'technologies' => ['rank-math', 'wordpress'],
        ],
        [
            'slug' => 'products-software',
            'name' => 'Products & Software',
            'tagline' => 'We build our own tools, too.',
            'short_description' => 'WordPress plugins and internal software KMD builds and uses itself.',
            'description' => 'KMD builds its own WordPress plugins and internal tools — KMD Docs Pro and Elementor Auth Pro among them — with the same engineering standard client work gets, tested under KMD\'s own daily use before anyone else sees it.',
            'problem' => 'Most agencies only ever build for clients, which means their own tools — if they have any — are rarely tested under real, daily use before being handed to someone else.',
            'outcomes' => [
                'Plugins and tools built with the same engineering standard as client work',
                'Real products used by KMD itself before they\'re offered to anyone else',
                'A track record of shipped software, not just client sites',
                'Reusable systems that shorten future builds',
            ],
            'icon' => 'package',
            'featured_image' => '/images/services/wordpress-development.jpg',
            'is_featured' => false,
            'order' => 6,
            'technologies' => ['wordpress', 'php', 'laravel'],
        ],
    ];

    public function run(): void
    {
        foreach (self::SERVICES as $data) {
            $technologySlugs = $data['technologies'];
            unset($data['technologies']);

            $service = Service::updateOrCreate(
                ['slug' => $data['slug']],
                $data + ['status' => 'published'],
            );

            $technologyIds = Technology::query()->whereIn('slug', $technologySlugs)->pluck('id');
            $service->technologies()->sync($technologyIds);
        }
    }
}
