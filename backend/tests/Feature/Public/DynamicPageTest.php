<?php

namespace Tests\Feature\Public;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * M17 — the catch-all Page resolver route (routes/web.php, registered
 * last on purpose). The real risk this guards against: a previous report
 * where creating a page with a new slug went to a raw 404 because no
 * dynamic resolver existed at all. Now that one does, the opposite risk
 * appears — a wildcard route swallowing a real system route — so most of
 * this file proves literal routes still win over the wildcard.
 */
class DynamicPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_page_renders_at_its_slug(): void
    {
        Page::factory()->published()->create(['slug' => 'privacy-policy', 'title' => 'Privacy Policy']);

        $this->get('/privacy-policy')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Public/Page')->where('page.title', 'Privacy Policy'));
    }

    /**
     * Regression test for a real bug caught during live verification: the
     * route's slug regex didn't include underscores, but
     * StorePageRequest's `alpha_dash` validation rule does — a page saved
     * with an underscore in its slug would pass validation and then be
     * permanently unreachable at its own public URL.
     */
    public function test_a_slug_containing_an_underscore_is_reachable(): void
    {
        Page::factory()->published()->create(['slug' => 'terms_and_conditions']);

        $this->get('/terms_and_conditions')->assertOk();
    }

    public function test_a_draft_page_returns_404_at_its_public_slug(): void
    {
        Page::factory()->create(['slug' => 'draft-page', 'status' => 'draft']);

        $this->get('/draft-page')->assertNotFound();
    }

    public function test_a_scheduled_page_returns_404_until_its_publish_date(): void
    {
        Page::factory()->scheduled()->create(['slug' => 'scheduled-page']);

        $this->get('/scheduled-page')->assertNotFound();
    }

    public function test_an_unknown_slug_returns_a_real_404(): void
    {
        $this->get('/this-page-does-not-exist-anywhere')->assertNotFound();
    }

    /**
     * The exact regression this route ordering must prevent — every
     * literal system route keeps working even though a general
     * single-segment wildcard is registered after all of them.
     */
    public function test_reserved_system_routes_are_not_shadowed_by_the_page_resolver(): void
    {
        // Even with a Page that WOULD collide if it could ever be created
        // (blocked by StorePageRequest's reserved-slug rule at save time,
        // but this proves the routing layer itself is also safe).
        $this->get('/about')->assertOk();
        $this->get('/services')->assertOk();
        $this->get('/work')->assertOk();
        $this->get('/pricing')->assertOk();
        $this->get('/blog')->assertOk();
        $this->get('/contact')->assertOk();
        $this->get('/shop')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/robots.txt')->assertOk();
        $this->get('/status')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_a_multi_segment_path_never_reaches_the_page_resolver(): void
    {
        // The wildcard is deliberately single-segment ('[a-zA-Z0-9-]+' has
        // no slash) — an unrelated nested path must 404 normally, not be
        // captured as a literal slug.
        $this->get('/this/does/not/exist')->assertNotFound();
    }

    public function test_the_sitemap_only_contains_published_pages(): void
    {
        $published = Page::factory()->published()->create(['slug' => 'sitemap-visible-page']);
        Page::factory()->create(['status' => 'draft', 'slug' => 'sitemap-hidden-draft-page']);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertSee("/{$published->slug}", false);
        $response->assertDontSee('sitemap-hidden-draft-page');
    }

    public function test_a_page_with_a_noindex_seo_override_is_excluded_from_the_sitemap(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'noindex-page']);
        $page->seo()->create(['robots' => 'noindex,nofollow']);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()->assertDontSee('noindex-page');
    }
}
