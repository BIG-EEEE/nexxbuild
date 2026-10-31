<?php

namespace App\Support\Seo;

use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Support\Cache\ContentCache;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Str;
use Throwable;

/**
 * The SEO head written into the first HTML response, so search engines and
 * social previews (WhatsApp, LinkedIn, X) see a real title, description,
 * canonical, Open Graph and structured data without running JavaScript.
 *
 * It reads the same data the React `Seo` component does — the page's `seo`
 * prop where the controller provides one, otherwise the static title and
 * description each marketing page passes to `<Seo>` (mirrored in
 * {@see self::STATIC_PAGES}), then the SiteSetting defaults. The tags carry
 * Inertia's `inertia` attribute, so the client replaces them with React's
 * own on load instead of duplicating them.
 */
class ServerSeo
{
    /**
     * Marketing pages whose title/description live in the React page, by
     * route name. Keep in step with each page's `<Seo>` props.
     *
     * @var array<string, array{title: string, description?: string, path: string}>
     */
    private const STATIC_PAGES = [
        'home' => ['title' => 'Kwesi Moore Digital — WordPress, Ecommerce & Software Studio', 'path' => '/'],
        'about' => ['title' => 'About', 'description' => 'Kwesi Moore Digital is a WordPress, software, and AI systems studio founded by Emmanuel Oti in Accra, Ghana.', 'path' => '/about'],
        'services' => ['title' => 'Services', 'description' => 'WordPress development, e-commerce, custom systems, WordPress engineering, UI/UX design, and performance & SEO from Kwesi Moore Digital.', 'path' => '/services'],
        'work' => ['title' => 'Work', 'description' => 'Selected work — WordPress websites, custom software, and digital platforms built or worked on by Kwesi Moore Digital.', 'path' => '/work'],
        'contact' => ['title' => 'Contact', 'description' => 'Start a project with Kwesi Moore Digital — WordPress, ecommerce, custom software, and AI systems.', 'path' => '/contact'],
        'start-project' => ['title' => 'Start a Project', 'description' => "Tell us what you're building — pick a project type and answer only the questions relevant to it, so we can start with a clear, complete picture.", 'path' => '/start-a-project'],
    ];

    /** Routes that must never be indexed, whatever their props say. */
    private const NOINDEX_ROUTES = ['cart.*', 'checkout.*', 'receipt.*', 'portal.*', 'install.*', 'login', 'password.*', 'verification.*', 'otp.*', 'invitations.*', 'search'];

    /**
     * @param  array<string, mixed>  $page  the Inertia page object (`$page` in app.blade.php)
     * @return array<string, mixed>|null null when the page has no SEO to render (app screens)
     */
    public static function for(array $page): ?array
    {
        try {
            return (new self)->build($page);
        } catch (Throwable) {
            // The installer renders through this shell before a database
            // exists — never take a page down over its SEO head.
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $page
     * @return array<string, mixed>|null
     */
    private function build(array $page): ?array
    {
        $route = request()->route()?->getName();
        $props = $page['props'] ?? [];
        $seo = is_array($props['seo'] ?? null) ? $props['seo'] : (self::STATIC_PAGES[$route] ?? null);

        $noindexRoute = $route !== null && collect(self::NOINDEX_ROUTES)->contains(fn (string $pattern) => Str::is($pattern, $route));
        if ($seo === null && ! $noindexRoute) {
            return null;
        }

        $settings = SiteSetting::current();
        $brand = $settings->brand_name ?: config('app.name');
        $title = $seo['title'] ?? null ?: ($settings->seo_default_title ?: $brand);
        // Matches the app's title template (`${title} · ${appName}`), minus
        // the doubled brand when a page title already names it.
        $fullTitle = Str::contains($title, $brand) ? $title : "{$title} · {$brand}";
        $description = self::trimAtWord((string) ($seo['description'] ?? null ?: $settings->seo_default_description), 160);
        $path = $seo['path'] ?? '/'.ltrim(request()->path(), '/');
        $canonical = $seo['canonical'] ?? null ?: url($path === '/' ? '/' : $path);
        $image = $seo['image'] ?? null ?: $settings->seo_default_og_image;

        return [
            'title' => $title,
            'fullTitle' => $fullTitle,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $noindexRoute ? 'noindex,nofollow' : self::withPreviewDirectives($seo['robots'] ?? null ?: ($settings->seo_robots_default ?: 'index,follow')),
            'siteName' => $brand,
            'type' => in_array($route, ['blog.show'], true) ? 'article' : 'website',
            'image' => $image ? url($image) : null,
            'imageAlt' => $title,
            'jsonLd' => $noindexRoute ? [] : [...$this->graph($settings, $brand, $route, $title, $description, $canonical), ...$this->faqPage($props, $canonical)],
        ];
    }

    /**
     * Indexable pages also let Google show large image previews and full
     * snippets in results and AI Overviews. Mirrored in the React `Seo`
     * component so the tag doesn't change when the client takes over.
     */
    public static function withPreviewDirectives(string $robots): string
    {
        if (str_contains($robots, 'noindex') || str_contains($robots, 'max-')) {
            return $robots;
        }

        return $robots.',max-image-preview:large,max-snippet:-1,max-video-preview:-1';
    }

    /** Search results show about 155 characters; cut at a word so the snippet never ends mid-word. */
    public static function trimAtWord(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
        if (Str::length($text) <= $max) {
            return $text;
        }
        $cut = Str::substr($text, 0, $max - 1);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space !== false && $space > $max * 0.6 ? Str::substr($cut, 0, $space) : $cut, ' ,;:.-').'…';
    }

    /**
     * Built only from data the site actually has — no invented ratings,
     * prices or reviews. Blog posts are left to the page's own
     * StructuredData (BlogPosting) so they aren't described twice.
     *
     * @return list<array<string, mixed>>
     */
    /**
     * FAQPage for any page that shows question-and-answer pairs (home,
     * pricing, each service): the content AI assistants and answer engines
     * quote most. Built from the same published FAQs the page renders, so
     * the markup never says anything the visitor can't see.
     *
     * @param  array<string, mixed>  $props
     * @return list<array<string, mixed>>
     */
    private function faqPage(array $props, string $canonical): array
    {
        // The home page can hide its FAQ section; hidden FAQs get no markup.
        $home = $props['homepageSettings'] ?? null;
        $home = $home instanceof Arrayable ? $home->toArray() : $home;
        if (is_array($home) && array_key_exists('faq_visible', $home) && ! $home['faq_visible']) {
            return [];
        }

        $faqs = $props['faqs'] ?? ($props['service']['faqs'] ?? null);
        if ($faqs instanceof Arrayable) {
            $faqs = $faqs->toArray();
        }
        if (! is_array($faqs)) {
            return [];
        }

        $questions = [];
        foreach ($faqs as $faq) {
            $faq = $faq instanceof Arrayable ? $faq->toArray() : (array) $faq;
            $question = trim(strip_tags((string) ($faq['question'] ?? '')));
            $answer = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($faq['answer'] ?? ''))) ?? '');
            if ($question !== '' && $answer !== '') {
                $questions[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
            }
        }

        return $questions === [] ? [] : [['@type' => 'FAQPage', '@id' => $canonical.'#faq', 'mainEntity' => $questions]];
    }

    private function graph(SiteSetting $settings, string $brand, ?string $route, string $title, string $description, string $canonical): array
    {
        $home = url('/');
        $about = Str::limit(trim(strip_tags((string) $settings->seo_default_description)), 300, '…');
        $phone = $settings->contact_phone ?: $settings->contact_whatsapp;
        $contact = array_filter(['@type' => 'ContactPoint', 'contactType' => 'sales', 'email' => $settings->contact_email, 'telephone' => $phone, 'availableLanguage' => 'English']);
        $organization = array_filter([
            '@type' => 'Organization',
            '@id' => $home.'#organization',
            'name' => $brand,
            'alternateName' => $settings->short_name ?: null,
            'url' => $home,
            'logo' => $settings->logo_path ? url($settings->logo_path) : ($settings->seo_default_og_image ? url($settings->seo_default_og_image) : null),
            'description' => $about ?: null,
            'email' => $settings->contact_email,
            'telephone' => $phone,
            // contact_location is free text ("Accra, Ghana"); it goes in as
            // the locality rather than being guessed into street/region parts.
            'address' => $settings->contact_location ? ['@type' => 'PostalAddress', 'addressLocality' => $settings->contact_location] : null,
            'contactPoint' => count($contact) > 3 ? $contact : null,
            'sameAs' => ContentCache::remember('social-links', fn () => SocialLink::query()->active()->ordered()->pluck('url')->filter()->values()->all()) ?: null,
        ]);

        $graph = [
            $organization,
            [
                '@type' => 'WebSite',
                '@id' => $home.'#website',
                'name' => $brand,
                'url' => $home,
                ...($about ? ['description' => $about] : []),
                'inLanguage' => 'en',
                'publisher' => ['@id' => $home.'#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $home.'/search?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];

        $sections = [
            'services.show' => ['Services', '/services', 'Service'],
            'work.show' => ['Work', '/work', 'CreativeWork'],
            'shop.show' => ['Products', '/shop', 'Product'],
            'blog.show' => ['Blog', '/blog', null],
            'blog.category' => ['Blog', '/blog', null],
        ];

        if (isset($sections[$route])) {
            [$sectionName, $sectionPath, $type] = $sections[$route];
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $sectionName, 'item' => url($sectionPath)],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => $canonical],
                ],
            ];

            if ($type !== null) {
                $graph[] = array_filter([
                    '@type' => $type,
                    'name' => $title,
                    'description' => $description ?: null,
                    'url' => $canonical,
                    $type === 'Service' ? 'provider' : ($type === 'Product' ? 'brand' : 'creator') => ['@id' => $home.'#organization'],
                ]);
            }
        }

        return $graph;
    }
}
