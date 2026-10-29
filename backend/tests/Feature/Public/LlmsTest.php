<?php

namespace Tests\Feature\Public;

use App\Models\Post;
use App\Models\Service;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * llms.txt is the plain-text map AI assistants read; it must only ever list
 * what the public site itself shows.
 */
class LlmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests exercise the SEO engine with an explicit brand; NexxBuild's own defaults are
        // asserted in SiteSettingAdminTest.
        SiteSetting::current()->update(['brand_name' => 'Kwesi Moore Digital', 'short_name' => 'KMD']);
    }

    public function test_llms_txt_describes_the_studio_and_its_published_content(): void
    {
        SiteSetting::current()->update(['seo_default_description' => 'We build WordPress sites and custom software.']);
        Service::factory()->create(['name' => 'WordPress Development', 'slug' => 'wordpress-development', 'short_description' => 'Fast, editable WordPress sites.']);
        Service::factory()->draft()->create(['name' => 'Secret Draft Service']);
        Post::factory()->published()->create(['title' => 'Choosing a host', 'slug' => 'choosing-a-host']);
        Post::factory()->create(['title' => 'Unpublished thoughts']);

        $response = $this->get('/llms.txt');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
        $response->assertSee('# Kwesi Moore Digital', false);
        $response->assertSee('> We build WordPress sites and custom software.', false);
        $response->assertSee('- [WordPress Development]('.url('/services/wordpress-development').'): Fast, editable WordPress sites.', false);
        $response->assertSee('- [Choosing a host]('.url('/blog/choosing-a-host').')', false);
        $response->assertDontSee('Secret Draft Service');
        $response->assertDontSee('Unpublished thoughts');
        $response->assertSee(url('/llms-full.txt'), false);
    }

    public function test_llms_full_txt_includes_the_text_of_published_posts(): void
    {
        Post::factory()->published()->create([
            'title' => 'Speeding up WooCommerce',
            'slug' => 'speeding-up-woocommerce',
            'content' => [['type' => 'paragraph', 'data' => ['html' => '<p>Cache the cart fragments first.</p>']]],
        ]);

        $response = $this->get('/llms-full.txt');

        $response->assertOk();
        $response->assertSee('# Speeding up WooCommerce', false);
        $response->assertSee('Source: '.url('/blog/speeding-up-woocommerce'), false);
        $response->assertSee('Cache the cart fragments first.', false);
    }
}
