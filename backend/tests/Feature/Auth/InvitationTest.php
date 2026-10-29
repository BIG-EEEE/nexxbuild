<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function invite(string $email = 'invitee@example.com', string $role = 'Developer'): array
    {
        $inviter = User::factory()->create();
        $inviter->assignRole('Super Admin');

        return app(InvitationService::class)->create($email, $role, $inviter);
    }

    public function test_a_valid_invitation_can_be_accepted_and_creates_an_authenticated_user_with_the_invited_role(): void
    {
        [$invitation, $token] = $this->invite();

        $response = $this->post("/invitations/{$token}/accept", [
            'name' => 'Invited Person',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/portal');

        $user = User::where('email', $invitation->email)->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasRole('Developer'));
        $this->assertNotNull($user->email_verified_at);

        $invitation->refresh();
        $this->assertNotNull($invitation->accepted_at);
    }

    public function test_an_invitation_cannot_be_used_twice(): void
    {
        [, $token] = $this->invite();

        $this->post("/invitations/{$token}/accept", [
            'name' => 'First User',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $this->post('/logout');

        $response = $this->post("/invitations/{$token}/accept", [
            'name' => 'Second Attempt',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $this->assertSame(1, User::where('email', 'invitee@example.com')->count());
    }

    public function test_an_unknown_token_redirects_to_login_instead_of_erroring(): void
    {
        $this->get('/invitations/not-a-real-token/accept')->assertRedirect('/login');
    }

    public function test_creating_a_second_invitation_for_the_same_email_revokes_the_first(): void
    {
        [$first] = $this->invite('same@example.com');
        [$second, $secondToken] = $this->invite('same@example.com');

        $first->refresh();
        $this->assertNotNull($first->revoked_at);
        $this->assertNull($second->revoked_at);

        $response = $this->post("/invitations/{$secondToken}/accept", [
            'name' => 'Whoever',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/portal');
    }
}
