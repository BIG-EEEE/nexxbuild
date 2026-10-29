<?php

namespace Tests\Feature\Public;

use App\Models\Faq;
use App\Models\HomepageSetting;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The SEO head must be in the first HTML response — crawlers and social
 * previews (WhatsApp, LinkedIn) don't wait for React.
 */
class ServerSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests exercise the SEO engine with an explicit brand; NexxBuild's own defaults are
        // asserted in SiteSettingAdminTest.
        SiteSetting::current()->update(['brand_name' => 'Kwesi Moore Digital', 'short_name' => 'KMD']);
    }

    private function jsonLd(string $html): array
    {
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $m);

        return json_decode($m[1] ?? 'null', true) ?? [];
    }

    public function test_the_home_page_html_carries_its_seo_head(): void
    {
        SiteSetting::current()->update(['seo_default_description' => 'We build WordPress sites, ecommerce stores and custom software.', 'seo_default_og_image' => '/images/og.png']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<title inertia>Kwesi Moore Digital — WordPress, Ecommerce &amp; Software Studio</title>', $html);
        $this->assertStringContainsString('name="description" content="We build WordPress sites, ecommerce stores and custom software."', $html);
        $this->assertStringContainsString('rel="canonical" href="'.url('/').'"', $html);
        $this->assertStringContainsString('property="og:image" content="'.url('/images/og.png').'"', $html);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $html);
        $this->assertStringContainsString('name="robots" content="index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1"', $html);
    }

    public function test_a_page_title_never_carries_the_brand_twice(): void
    {
        $html = $this->get('/about')->getContent();

        $this->assertStringContainsString('<title inertia>About · Kwesi Moore Digital</title>', $html);
        $this->assertStringNotContainsString('Kwesi Moore Digital — WordPress, Ecommerce &amp; Software Studio · Kwesi Moore Digital', $this->get('/')->getContent());
    }

    public function test_structured_data_describes_the_organization_with_its_real_profiles(): void
    {
        SiteSetting::current()->update(['contact_email' => 'hello@example.test']);
        SocialLink::factory()->create(['url' => 'https://github.com/example', 'is_active' => true]);
        SocialLink::factory()->create(['url' => 'https://x.com/hidden', 'is_active' => false]);

        $graph = collect($this->jsonLd($this->get('/')->getContent())['@graph'] ?? []);
        $organization = $graph->firstWhere('@type', 'Organization');

        $this->assertSame('Kwesi Moore Digital', $organization['name']);
        $this->assertSame('hello@example.test', $organization['email']);
        $this->assertSame(['https://github.com/example'], $organization['sameAs']);
        $this->assertNotNull($graph->firstWhere('@type', 'WebSite'));
        $this->assertNull($graph->firstWhere('@type', 'AggregateRating'));
    }

    public function test_a_service_page_gets_its_own_title_breadcrumbs_and_service_schema(): void
    {
        $service = Service::factory()->create(['slug' => 'ecommerce', 'name' => 'E-commerce', 'short_description' => 'Online stores that sell.']);

        $html = $this->get('/services/ecommerce')->assertOk()->getContent();
        $graph = collect($this->jsonLd($html)['@graph']);

        $this->assertStringContainsString('<title inertia>E-commerce · Kwesi Moore Digital</title>', $html);
        $this->assertStringContainsString('content="Online stores that sell."', $html);
        $this->assertSame('E-commerce', $graph->firstWhere('@type', 'Service')['name']);
        $this->assertCount(3, $graph->firstWhere('@type', 'BreadcrumbList')['itemListElement']);
    }

    public function test_app_screens_are_kept_out_of_search_results(): void
    {
        $html = $this->get('/login')->getContent();

        $this->assertStringContainsString('name="robots" content="noindex,nofollow"', $html);
        $this->assertStringNotContainsString('application/ld+json', $html);
    }

    public function test_a_script_tag_in_a_title_cannot_break_out_of_the_structured_data(): void
    {
        Service::factory()->create(['slug' => 'xss', 'name' => 'Evil </script><script>alert(1)</script>']);

        $html = $this->get('/services/xss')->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
    }

    public function test_the_organization_carries_the_studio_description_and_location(): void
    {
        SiteSetting::current()->update(['seo_default_description' => 'A WordPress and software studio.', 'contact_location' => 'Accra, Ghana']);

        $graph = $this->jsonLd($this->get('/')->getContent())['@graph'];
        $org = collect($graph)->firstWhere('@type', 'Organization');
        $site = collect($graph)->firstWhere('@type', 'WebSite');

        $this->assertSame('A WordPress and software studio.', $org['description']);
        $this->assertSame(['@type' => 'PostalAddress', 'addressLocality' => 'Accra, Ghana'], $org['address']);
        $this->assertSame('KMD', $org['alternateName']);
        $this->assertSame('en', $site['inLanguage']);
    }

    public function test_home_page_faqs_carry_faqpage_markup(): void
    {
        Faq::factory()->create(['question' => 'How long does a website take?', 'answer' => '<p>Most sites take <b>four to six</b> weeks.</p>']);

        $graph = $this->jsonLd($this->get('/')->getContent())['@graph'];
        $faq = collect($graph)->firstWhere('@type', 'FAQPage');

        $this->assertNotNull($faq);
        $this->assertSame('How long does a website take?', $faq['mainEntity'][0]['name']);
        $this->assertSame('Most sites take four to six weeks.', $faq['mainEntity'][0]['acceptedAnswer']['text']);
    }

    public function test_hidden_home_page_faqs_get_no_markup(): void
    {
        Faq::factory()->create();
        HomepageSetting::current()->update(['faq_visible' => false]);

        $graph = $this->jsonLd($this->get('/')->getContent())['@graph'];

        $this->assertNull(collect($graph)->firstWhere('@type', 'FAQPage'));
    }

    public function test_a_service_page_marks_up_its_own_faqs(): void
    {
        $service = Service::factory()->create(['slug' => 'wordpress']);
        $service->faqs()->create(['question' => 'Do you host the site?', 'answer' => 'Yes, or on your own hosting.', 'status' => 'published', 'order' => 0]);

        $graph = $this->jsonLd($this->get('/services/wordpress')->getContent())['@graph'];

        $this->assertSame('Do you host the site?', collect($graph)->firstWhere('@type', 'FAQPage')['mainEntity'][0]['name']);
    }
}
