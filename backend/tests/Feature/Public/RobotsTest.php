<?php

namespace Tests\Feature\Public;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RobotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_disallows_the_portal_and_installer(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertSee('Disallow: /portal', false);
        $response->assertSee('Disallow: /install', false);
    }

    public function test_robots_txt_references_the_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertSee('Sitemap: '.url('/sitemap.xml'), false);
    }

    public function test_robots_txt_does_not_disallow_the_public_status_page(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertDontSee('Disallow: /status', false);
    }

    public function test_robots_txt_names_ai_answer_and_training_crawlers(): void
    {
        $response = $this->get('/robots.txt');

        foreach (['OAI-SearchBot', 'PerplexityBot', 'Claude-SearchBot', 'GPTBot', 'ClaudeBot', 'Google-Extended'] as $bot) {
            $response->assertSee("User-agent: {$bot}", false);
        }
        $response->assertDontSee('Disallow: /'.'
', false);
    }

    public function test_a_site_wide_noindex_default_closes_the_site_to_every_crawler(): void
    {
        SiteSetting::current()->update(['seo_robots_default' => 'noindex,nofollow']);

        $response = $this->get('/robots.txt');

        $response->assertSee('User-agent: *
Disallow: /
', false);
        $response->assertDontSee('GPTBot', false);
    }
}
