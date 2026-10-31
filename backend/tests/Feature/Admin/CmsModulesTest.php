<?php

namespace Tests\Feature\Admin;

use App\Models\Faq;
use App\Models\Project;
use App\Models\PublishEvent;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\Technology;
use App\Models\User;
use App\Support\Cms\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * NexxBuild keeps only its CMS pages in the admin. These tests boot the application in headless mode
 * (the dashboard route is chosen at boot) and prove that the copied KMD modules (licensing, platform,
 * commerce, clients, pricing, the blog and pages and the rest) answer 404 for everyone, while the CMS
 * pages — including the Form Builder, restored for contact/enquiry intake — still work.
 */
class CmsModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        putenv('CMS_HEADLESS=true');
        $_ENV['CMS_HEADLESS'] = $_SERVER['CMS_HEADLESS'] = 'true';

        parent::setUp();

        $this->assertTrue(config('cms.headless'));
        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        putenv('CMS_HEADLESS');
        unset($_ENV['CMS_HEADLESS'], $_SERVER['CMS_HEADLESS']);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    /** @var list<string> */
    private const BLOCKED = [
        // licensing, platform operations and updates
        '/portal/admin/platform', '/portal/admin/platform/license', '/portal/admin/platform/health',
        '/portal/admin/platform/readiness', '/portal/admin/status', '/portal/admin/status/incidents',
        // commerce
        '/portal/admin/commerce', '/portal/admin/commerce/orders', '/portal/admin/commerce/products',
        '/portal/admin/commerce/payment-settings', '/portal/admin/pricing', '/portal/orders',
        // client portal and CRM
        '/portal/admin/clients', '/portal/admin/inquiries', '/portal/admin/requests', '/portal/admin/projects',
        '/portal/my-work', '/portal/projects', '/portal/requests', '/portal/onboarding', '/portal/project-submissions',
        // KMD's own marketing-site content
        '/portal/admin/homepage', '/portal/admin/trust-items', '/portal/admin/website-manager',
        '/portal/admin/website/marquee-images', '/portal/admin/blog', '/portal/admin/pages',
        // other
        '/portal/admin/analytics', '/portal/admin/communications/sms/settings', '/portal/admin/settings/recaptcha',
        '/portal/notifications', '/portal/search-api',
    ];

    /** @var list<string> */
    private const ALLOWED = [
        '/portal', '/portal/admin/website/services', '/portal/admin/website/projects',
        '/portal/admin/website/technologies', '/portal/admin/website/faqs', '/portal/admin/website/testimonials',
        '/portal/admin/website/project-categories', '/portal/admin/navigation', '/portal/admin/media',
        '/portal/admin/redirects', '/portal/admin/seo', '/portal/admin/settings', '/portal/admin/settings/social-links',
        '/portal/admin/team', '/portal/admin/communications', '/portal/admin/communications/email/settings',
        '/portal/profile', '/portal/admin/forms',
    ];

    public function test_every_kmd_module_is_gone_even_for_a_super_admin(): void
    {
        $admin = $this->superAdmin();

        foreach (self::BLOCKED as $path) {
            $this->actingAs($admin)->get($path)->assertNotFound("{$path} must not exist");
        }
    }

    public function test_the_kmd_modules_do_not_even_confirm_they_exist_to_a_visitor(): void
    {
        foreach (['/portal/admin/platform/license', '/portal/admin/commerce', '/portal/admin/clients'] as $path) {
            // A guest gets the same 404, not a redirect to the login, so the login does not reveal them.
            $this->get($path)->assertNotFound();
        }
        // The pages that do exist still send a guest to the login.
        $this->get('/portal/admin/website/services')->assertRedirect('/login');
    }

    public function test_writes_to_the_disabled_modules_are_refused_too(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->put('/portal/admin/platform/license', ['license_key' => 'x'])->assertNotFound();
        $this->actingAs($admin)->post('/portal/admin/commerce/products', ['name' => 'x'])->assertNotFound();
        $this->actingAs($admin)->post('/portal/admin/clients', ['name' => 'x'])->assertNotFound();
        $this->actingAs($admin)->post('/portal/admin/pricing', ['name' => 'x'])->assertNotFound();
    }

    public function test_the_cms_pages_work(): void
    {
        $admin = $this->superAdmin();

        foreach (self::ALLOWED as $path) {
            $this->actingAs($admin)->get($path)->assertOk("{$path} should load");
        }
    }

    public function test_the_module_list_matches_the_pages_that_exist(): void
    {
        foreach (self::ALLOWED as $path) {
            $this->assertTrue(Modules::allows($path), $path);
        }
        foreach (self::BLOCKED as $path) {
            $this->assertFalse(Modules::allows($path), $path);
        }
        // Paths outside /portal (login, API, health) are not this gate's business.
        foreach (['/login', '/api/v1/services', '/up', '/otp/verify'] as $path) {
            $this->assertTrue(Modules::allows($path), $path);
        }
        // A lookalike prefix must not slip through.
        $this->assertFalse(Modules::allows('/portal/admin/website/services-evil/../../platform'));
        $this->assertTrue(Modules::allows('/portalx'), '/portalx is not under /portal: this gate leaves it to the router (404)');
        $this->assertFalse(Modules::allows('/portal//admin/platform'));
        $this->assertFalse(Modules::allows('/portal/admin\\platform'));
    }

    public function test_the_dashboard_is_the_nexxbuild_content_dashboard_with_only_real_figures(): void
    {
        Service::factory()->create(['status' => 'published']);
        Service::factory()->create(['status' => 'published']);
        Service::factory()->create(['status' => 'draft']);
        Technology::factory()->create(['is_active' => true]);
        Technology::factory()->create(['is_active' => false]);
        Faq::factory()->create(['status' => 'published']);
        $live = Project::factory()->published()->create(['name' => 'Live one', 'permission_recorded_at' => now()]);
        Project::factory()->published()->create(['name' => 'No permission', 'permission_recorded_at' => null]);
        Project::factory()->unpublished()->create(['name' => 'Private one', 'permission_recorded_at' => now()]);

        $this->actingAs($this->superAdmin())
            ->get('/portal')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/ContentDashboard')
                ->where('stats.services', ['published' => 2, 'draft' => 1, 'archived' => 0])
                ->where('stats.projects', ['live' => 1, 'heldBack' => 2])
                ->where('stats.technologies', ['active' => 1, 'hidden' => 1])
                ->where('stats.faqs', ['published' => 1, 'draft' => 0])
                ->where('stats.testimonials', ['published' => 0, 'draft' => 0])
                ->has('heldBack', 2)
                ->where('heldBack.0.reasons', fn ($r) => collect($r)->contains('Publication permission is not recorded'))
                ->missing('stats.enquiries')
                ->missing('stats.revenue'));

        $this->assertNotNull($live->fresh());
    }

    public function test_held_back_projects_say_why(): void
    {
        Project::factory()->scheduled()->create(['name' => 'Future', 'permission_recorded_at' => now()]);
        Project::factory()->unpublished()->create(['name' => 'Private', 'permission_recorded_at' => null]);

        $this->actingAs($this->superAdmin())->get('/portal')->assertOk()->assertInertia(fn ($page) => $page
            ->where('heldBack', function ($rows) {
                $byName = collect($rows)->keyBy('name');
                $this->assertContains('Publish date is in the future', $byName['Future']['reasons']);
                $this->assertContains('Not set to public', $byName['Private']['reasons']);
                $this->assertContains('Publication permission is not recorded', $byName['Private']['reasons']);

                return true;
            }));
    }

    public function test_the_dashboard_reports_publishing_failures_and_missing_sign_in_email(): void
    {
        PublishEvent::query()->create(['tags' => ['services'], 'subject_type' => 'Service', 'subject_slug' => 'web', 'action' => 'saved', 'status' => 'failed', 'http_status' => 500, 'error' => 'Frontend answered HTTP 500.', 'attempts' => 1]);

        $this->actingAs($this->superAdmin())->get('/portal')->assertInertia(fn ($page) => $page
            ->where('publishing.configured', false)
            ->where('publishing.events.0.status', 'failed')
            ->where('signInEmailReady', false));
    }

    public function test_an_empty_site_gets_an_empty_dashboard_not_invented_numbers(): void
    {
        $this->actingAs($this->superAdmin())->get('/portal')->assertInertia(fn ($page) => $page
            ->where('stats.services.published', 0)
            ->where('stats.projects', ['live' => 0, 'heldBack' => 0])
            ->has('heldBack', 0)
            ->has('recent', 0));
    }

    public function test_the_admin_shares_the_headless_flag_and_the_website_address(): void
    {
        config(['frontend.site_url' => 'https://example.test/']);

        $this->actingAs($this->superAdmin())->get('/portal/admin/website/projects')->assertInertia(fn ($page) => $page
            ->where('headless', true)
            ->where('frontendUrl', 'https://example.test'));
    }

    /* -------------------------------- redirects screen -------------------------------- */

    public function test_an_admin_can_add_switch_off_and_remove_a_redirect(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post('/portal/admin/redirects', ['from_path' => '/services/old', 'to_path' => '/services/new'])
            ->assertSessionHasNoErrors();
        $rule = Redirect::query()->firstOrFail();
        $this->assertSame(301, $rule->status_code);
        $this->getJson('/api/v1/redirects')->assertJsonPath('data.0.from', '/services/old');

        $this->actingAs($admin)->put("/portal/admin/redirects/{$rule->id}", ['is_active' => false])->assertSessionHasNoErrors();
        $this->assertSame([], $this->getJson('/api/v1/redirects')->json('data'));

        $this->actingAs($admin)->delete("/portal/admin/redirects/{$rule->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, Redirect::query()->count());
    }

    public function test_the_redirects_screen_refuses_unsafe_and_looping_rules(): void
    {
        $admin = $this->superAdmin();

        foreach (['https://evil.example/x', '//evil.example/x', 'javascript:alert(1)', 'no-slash', '/a b'] as $bad) {
            $this->actingAs($admin)->post('/portal/admin/redirects', ['from_path' => '/old', 'to_path' => $bad])
                ->assertSessionHasErrors('to_path');
        }
        $this->assertSame(0, Redirect::query()->count());

        $this->actingAs($admin)->post('/portal/admin/redirects', ['from_path' => '/a', 'to_path' => '/b'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/portal/admin/redirects', ['from_path' => '/b', 'to_path' => '/a'])->assertSessionHasErrors('to_path');
        // The same source with a trailing slash is the same rule, and says so instead of failing with a 500.
        $this->actingAs($admin)->post('/portal/admin/redirects', ['from_path' => '/a/', 'to_path' => '/c'])->assertSessionHasErrors('from_path');
        $this->assertSame(1, Redirect::query()->count());
    }

    public function test_only_people_who_manage_the_website_can_use_the_redirects_screen(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)->get('/portal/admin/redirects')->assertForbidden();
        $this->actingAs($client)->post('/portal/admin/redirects', ['from_path' => '/a', 'to_path' => '/b'])->assertForbidden();
        $this->assertSame(0, Redirect::query()->count());
    }
}
