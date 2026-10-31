<?php

namespace Tests\Feature\Public;

use App\Models\Service;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The sitemap, feed and llms.txt are cached, but an edit must show up on
 * the very next request — editors never clear caches by hand.
 */
class ContentCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // The array store forgets between requests only if the app is rebuilt;
        // a shared store proves the version bump is what invalidates.
        config(['cache.default' => 'array']);
        SiteSetting::current()->update(['brand_name' => 'Kwesi Moore Digital', 'short_name' => 'KMD']);
    }

    public function test_a_new_service_appears_in_the_cached_sitemap_and_llms_txt(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/services/brand-new-service', false);
        $this->get('/llms.txt')->assertOk()->assertDontSee('Brand New Service');

        Service::factory()->create(['name' => 'Brand New Service', 'slug' => 'brand-new-service']);

        $this->get('/sitemap.xml')->assertSee(url('/services/brand-new-service'), false);
        $this->get('/llms.txt')->assertSee('Brand New Service');
    }

    public function test_unpublishing_a_service_removes_it_from_the_cached_sitemap(): void
    {
        $service = Service::factory()->create(['slug' => 'going-away']);
        $this->get('/sitemap.xml')->assertSee(url('/services/going-away'), false);

        $service->update(['status' => 'draft']);

        $this->get('/sitemap.xml')->assertDontSee(url('/services/going-away'), false);
    }

    public function test_a_settings_change_is_seen_on_the_next_request(): void
    {
        $this->get('/llms.txt')->assertSee('# Kwesi Moore Digital', false);

        SiteSetting::query()->first()->update(['brand_name' => 'KMD Studio']);

        $this->get('/llms.txt')->assertSee('# KMD Studio', false);
        $this->assertSame('KMD Studio', SiteSetting::current()->brand_name);
    }
}
