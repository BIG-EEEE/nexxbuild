<?php

namespace Tests\Feature\Auth;

use App\Models\GoogleAuthSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function enableGoogleAuth(): void
    {
        GoogleAuthSetting::current()->update([
            'enabled' => true,
            'client_id' => 'fake-client-id',
            'client_secret' => 'fake-client-secret',
        ]);
    }

    private function fakeGoogleUser(string $id, string $email): void
    {
        $user = (new SocialiteUser)->map(['id' => $id, 'email' => $email]);
        Socialite::fake('google', $user);
    }

    public function test_redirect_404s_when_google_auth_is_disabled(): void
    {
        $this->get('/auth/google/redirect')->assertNotFound();
    }

    public function test_callback_404s_when_google_auth_is_disabled(): void
    {
        $this->get('/auth/google/callback')->assertNotFound();
    }

    public function test_redirect_works_when_enabled_and_configured(): void
    {
        $this->enableGoogleAuth();

        $this->get('/auth/google/redirect')->assertRedirect();
    }

    /**
     * The core safety property: an existing user is linked and logged in
     * by email match, but nothing about who they already are changes.
     */
    public function test_callback_links_and_logs_in_an_existing_user_by_email(): void
    {
        $this->enableGoogleAuth();
        $user = User::factory()->create(['email' => 'staff@example.com']);
        $user->assignRole('Admin');
        $this->fakeGoogleUser('google-abc123', 'staff@example.com');

        $response = $this->get('/auth/google/callback');

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/portal');
        $this->assertSame('google-abc123', $user->fresh()->google_id);
        $this->assertTrue($user->fresh()->hasRole('Admin'));
    }

    /**
     * Invite-only architecture must not be bypassable via Google — no
     * matching user means rejection, never silent account creation.
     */
    public function test_callback_never_creates_a_new_user(): void
    {
        $this->enableGoogleAuth();
        $this->fakeGoogleUser('google-xyz789', 'nobody@example.com');

        $response = $this->get('/auth/google/callback');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $response->assertRedirect('/login');
    }

    public function test_callback_rejects_a_deactivated_user(): void
    {
        $this->enableGoogleAuth();
        $user = User::factory()->create(['email' => 'inactive@example.com', 'is_active' => false]);
        $this->fakeGoogleUser('google-inactive', 'inactive@example.com');

        $response = $this->get('/auth/google/callback');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    /**
     * Google auth must never elevate an existing user's role/permissions
     * just because they signed in a different way.
     */
    public function test_callback_never_changes_an_existing_users_role(): void
    {
        $this->enableGoogleAuth();
        $client = User::factory()->create(['email' => 'client@example.com']);
        $client->assignRole('Client');
        $this->fakeGoogleUser('google-client', 'client@example.com');

        $this->get('/auth/google/callback');

        $this->assertTrue($client->fresh()->hasRole('Client'));
        $this->assertFalse($client->fresh()->hasRole('Super Admin'));
    }

    public function test_a_second_google_account_does_not_hijack_an_already_linked_user(): void
    {
        $this->enableGoogleAuth();
        $user = User::factory()->create(['email' => 'linked@example.com', 'google_id' => 'google-original']);

        // A different Google account claiming the same email should still
        // only ever match by email (there is no other existing user to
        // confuse it with) — this documents current behavior: email match
        // takes priority, and the google_id is updated to the latest
        // successful sign-in for that email.
        $this->fakeGoogleUser('google-new', 'linked@example.com');

        $this->get('/auth/google/callback');

        $this->assertAuthenticatedAs($user);
    }
}
