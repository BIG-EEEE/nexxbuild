<?php

namespace Tests\Feature\Public;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ComingSoonTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_normal_homepage_renders_when_coming_soon_is_disabled(): void
    {
        SiteSetting::current()->update(['coming_soon_enabled' => false]);

        $this->get('/')->assertInertia(fn ($page) => $page->component('Public/Home'));
    }

    public function test_a_signed_out_visitor_sees_the_coming_soon_page_when_enabled(): void
    {
        SiteSetting::current()->update([
            'coming_soon_enabled' => true,
            'coming_soon_headline' => 'We are launching soon',
        ]);

        $this->get('/')
            ->assertStatus(503)
            ->assertInertia(fn ($page) => $page
                ->component('Public/ComingSoon')
                ->where('settings.headline', 'We are launching soon'));
    }

    /**
     * 503 (not 200) so search engines treat this as a temporary
     * unavailability rather than indexing the placeholder as real content
     * — the `noindex` meta tag alone isn't sufficient (M-final-hardening
     * audit finding).
     */
    public function test_coming_soon_responds_with_503_and_a_retry_after_header(): void
    {
        SiteSetting::current()->update(['coming_soon_enabled' => true]);

        $this->get('/')
            ->assertStatus(503)
            ->assertHeader('Retry-After');
    }

    public function test_a_super_admin_still_sees_the_real_site_while_coming_soon_is_enabled(): void
    {
        SiteSetting::current()->update(['coming_soon_enabled' => true]);

        Role::findOrCreate('Super Admin');
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)
            ->get('/')
            ->assertInertia(fn ($page) => $page->component('Public/Home'));
    }

    public function test_the_portal_remains_reachable_while_coming_soon_is_enabled(): void
    {
        SiteSetting::current()->update(['coming_soon_enabled' => true]);

        // Unauthenticated portal access still redirects to login, not to
        // Coming Soon — Coming Soon never blocks the portal at all.
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_the_status_page_remains_reachable_while_coming_soon_is_enabled(): void
    {
        SiteSetting::current()->update(['coming_soon_enabled' => true]);

        $this->get('/status')->assertInertia(fn ($page) => $page->component('Public/Status'));
    }

    public function test_coming_soon_sets_a_noindex_robots_directive(): void
    {
        SiteSetting::current()->update(['coming_soon_enabled' => true]);

        $this->get('/')->assertInertia(
            fn ($page) => $page->where('seo.robots', 'noindex,nofollow')
        );
    }

    public function test_disabling_coming_soon_immediately_restores_the_public_site(): void
    {
        SiteSetting::current()->update(['coming_soon_enabled' => true]);
        $this->get('/')->assertInertia(fn ($page) => $page->component('Public/ComingSoon'));

        SiteSetting::current()->update(['coming_soon_enabled' => false]);
        $this->get('/')->assertInertia(fn ($page) => $page->component('Public/Home'));
    }
}
