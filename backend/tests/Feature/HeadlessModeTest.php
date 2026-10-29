<?php

namespace Tests\Feature;

use App\Models\InstallationState;
use App\Models\LicenseState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\BootsHeadless;
use Tests\TestCase;

/**
 * CMS_HEADLESS=true is how NexxBuild runs this backend: admin portal and content API only. These
 * tests boot the whole application in that mode (the route file is chosen at boot) and prove the
 * KMD product surface (marketing site, shop, installer, licence lock, phone-home) is gone.
 */
class HeadlessModeTest extends TestCase
{
    use BootsHeadless;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(config('cms.headless'), 'the application must have booted in headless mode');
    }

    public function test_the_root_sends_visitors_to_the_admin_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_none_of_the_kmd_public_site_shop_or_installer_exists(): void
    {
        foreach ([
            '/about', '/services', '/services/anything', '/work', '/work/anything', '/pricing', '/blog',
            '/blog/feed', '/contact', '/start-a-project', '/shop', '/cart', '/checkout', '/search', '/status',
            '/sitemap.xml', '/robots.txt', '/llms.txt', '/install', '/install/license',
            '/some-page-slug', '/receipt/1',
        ] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_payment_webhooks_and_public_form_posts_are_not_routable(): void
    {
        $this->post('/webhooks/stripe')->assertNotFound();
        $this->post('/webhooks/paystack')->assertNotFound();
        $this->post('/contact')->assertNotFound();
        $this->post('/forms/start-a-project/submit')->assertNotFound();
        $this->post('/install/license')->assertNotFound();
    }

    public function test_login_and_health_and_the_api_still_work(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/up')->assertOk();
        $this->getJson('/api/v1/services')->assertOk()->assertJsonStructure(['data', 'meta']);
    }

    public function test_a_missing_licence_or_installer_row_never_locks_the_instance(): void
    {
        LicenseState::query()->delete();
        InstallationState::query()->delete();

        $this->get('/login')->assertOk();
        $this->getJson('/api/v1/site')->assertOk();
    }

    public function test_the_portal_requires_a_signed_in_user(): void
    {
        $this->get('/portal')->assertRedirect('/login');
        $this->get('/portal/admin/website/services')->assertRedirect('/login');
        $this->get('/portal/admin/website/projects')->assertRedirect('/login');
        $this->post('/portal/admin/website/projects', ['name' => 'x'])->assertRedirect('/login');
        $this->put('/portal/admin/website/technologies/1', [])->assertRedirect('/login');
        $this->put('/portal/admin/homepage', [])->assertNotFound(); // KMD module, not part of NexxBuild
    }

    public function test_nothing_is_scheduled_that_calls_the_kmd_licence_or_update_servers(): void
    {
        Artisan::call('schedule:list');
        $schedule = Artisan::output();

        $this->assertStringNotContainsString('license:validate', $schedule);
        $this->assertStringNotContainsString('updates:check', $schedule);
        $this->assertStringContainsString('queue:work', $schedule, 'ordinary housekeeping stays scheduled');
    }

    public function test_seeding_never_creates_kmd_content_or_a_default_account(): void
    {
        Artisan::call('db:seed', ['--force' => true]);

        $this->assertSame(0, User::query()->count(), 'no default administrator is created');
        $this->assertSame(0, \App\Models\Service::query()->count());
        $this->assertSame(0, \App\Models\Project::query()->count());
        $this->assertSame(0, \App\Models\SocialLink::query()->count());
        $this->assertSame(0, \App\Models\Technology::query()->count());
        $this->assertDatabaseMissing('users', ['email' => 'emmanuel@kwesimooredigital.com']);
        $this->assertSame('NexxBuild', \App\Models\SiteSetting::current()->brand_name);
    }

    public function test_the_web_triggered_scheduler_is_off_because_a_real_cron_runs_it(): void
    {
        // The web pool cannot start processes (proc_open is disabled on the server), and the
        // scheduler needs them, so the shared-hosting fallback must do nothing in headless mode.
        \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\OpportunisticScheduler::TRIGGER_KEY);
        InstallationState::query()->updateOrCreate([], ['installed_at' => now()]);

        (new \App\Http\Middleware\OpportunisticScheduler)->terminate(
            \Illuminate\Http\Request::create('/portal'),
            new \Symfony\Component\HttpFoundation\Response,
        );

        $this->assertNull(\Illuminate\Support\Facades\Cache::get(\App\Http\Middleware\OpportunisticScheduler::TRIGGER_KEY));
    }

    /* ------------------------------- provisioning ------------------------------- */

    public function test_provisioning_creates_the_first_super_admin_once_and_shows_the_password_once(): void
    {
        InstallationState::query()->delete();

        $this->artisan('cms:provision', ['--name' => 'Site Owner', '--email' => 'owner@example.org'])
            ->expectsOutputToContain('Super Admin created: owner@example.org')
            ->expectsOutputToContain('Password (shown once')
            ->assertSuccessful();

        $user = User::query()->where('email', 'owner@example.org')->firstOrFail();
        $this->assertTrue($user->hasRole('Super Admin'));
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(InstallationState::isInstalled());

        $this->artisan('cms:provision', ['--name' => 'Second', '--email' => 'second@example.org'])
            ->expectsOutputToContain('already provisioned')
            ->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'second@example.org']);
    }

    public function test_provisioning_rejects_a_weak_password_and_a_bad_email(): void
    {
        InstallationState::query()->delete();

        $this->artisan('cms:provision', ['--name' => 'A', '--email' => 'a@example.org', '--password' => 'short'])->assertFailed();
        $this->artisan('cms:provision', ['--name' => 'A', '--email' => 'not-an-email'])->assertFailed();
        $this->assertSame(0, User::query()->count());
    }

    public function test_a_provisioned_admin_can_sign_in_and_reach_the_portal(): void
    {
        InstallationState::query()->delete();
        $this->artisan('cms:provision', ['--name' => 'Owner', '--email' => 'owner@example.org', '--password' => 'correct-horse-battery'])->assertSuccessful();

        $user = User::query()->where('email', 'owner@example.org')->firstOrFail();

        $this->actingAs($user)->get('/portal')->assertSuccessful();
    }
}
