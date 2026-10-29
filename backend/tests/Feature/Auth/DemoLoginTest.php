<?php

namespace Tests\Feature\Auth;

use App\Support\Demo\DemoAccounts;
use Illuminate\Support\Facades\Artisan;
use Tests\Feature\Portal\PortalTestCase;

class DemoLoginTest extends PortalTestCase
{
    protected function tearDown(): void
    {
        config(['demo.enabled' => false]);

        parent::tearDown();
    }

    public function test_the_login_page_shows_no_demo_panel_outside_demo_mode(): void
    {
        config(['demo.enabled' => false]);

        $this->get('/login')
            ->assertInertia(fn ($page) => $page->where('demoAccounts', null));
    }

    public function test_the_login_page_lists_all_five_demo_accounts_in_demo_mode(): void
    {
        config(['demo.enabled' => true]);

        $this->get('/login')
            ->assertInertia(fn ($page) => $page
                ->has('demoAccounts', 5)
                ->where('demoAccounts.0.password', DemoAccounts::PASSWORD));
    }

    /**
     * The login page fills the real email/password fields from a chosen
     * demo account (M17.2) — no separate bypass route, just the standard
     * credentials-based login. This confirms the seeded password actually
     * authenticates through the genuine LoginRequest flow, followed by
     * the real OTP step (M18 §C) — demo accounts still go through it,
     * they just get the code shown on-screen instead of emailed.
     */
    public function test_a_seeded_demo_account_can_sign_in_through_the_real_login_form(): void
    {
        config(['demo.enabled' => true]);
        Artisan::call('demo:accounts');

        $this->post('/login', [
            'email' => 'demo-pm@kmdagency.demo',
            'password' => DemoAccounts::PASSWORD,
        ])->assertRedirect('/otp/verify');

        $this->assertGuest();

        $demoCode = $this->app['session']->get('otp.demo_code');
        $this->assertNotNull($demoCode);

        $response = $this->post('/otp/verify', ['code' => $demoCode]);

        $response->assertRedirect(route('portal.dashboard', absolute: false));
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->hasRole('Project Manager'));
    }

    public function test_the_seed_command_is_a_no_op_outside_demo_mode(): void
    {
        config(['demo.enabled' => false]);

        Artisan::call('demo:accounts');

        $this->assertDatabaseMissing('users', ['email' => 'demo-superadmin@kmdagency.demo']);
    }

    public function test_the_seed_command_creates_all_five_roles_correctly(): void
    {
        config(['demo.enabled' => true]);

        Artisan::call('demo:accounts');

        foreach (DemoAccounts::all() as $account) {
            $this->assertDatabaseHas('users', ['email' => $account['email']]);
        }
    }
}
