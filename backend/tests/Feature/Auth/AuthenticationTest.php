<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_correct_credentials_do_not_authenticate_alone_and_advance_to_otp_verification(): void
    {
        // M18 §C — a correct password never creates a session by itself
        // anymore; see OtpLoginTest for the full OTP flow.
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/otp/verify');
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_there_is_no_open_registration_route(): void
    {
        $this->get('/register')->assertNotFound();

        // M17 — the Page CMS catch-all (`GET /{slug}`) now matches this
        // URI's pattern, so a POST to it correctly 405s (a route exists
        // for GET, not POST) rather than 404ing as if nothing matched at
        // all. Same standard behavior any page-slug system has; the
        // guarantee that matters — no open registration endpoint exists —
        // still holds either way.
        $this->post('/register')->assertStatus(405);
    }

    public function test_unverified_users_are_redirected_to_the_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/portal')->assertRedirect('/verify-email');
    }

    public function test_guests_are_redirected_from_the_portal_to_login(): void
    {
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
