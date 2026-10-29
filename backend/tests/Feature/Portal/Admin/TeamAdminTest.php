<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Client;
use App\Models\User;
use App\Notifications\StaffInvitedNotification;
use App\Services\InvitationService;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Portal\PortalTestCase;

class TeamAdminTest extends PortalTestCase
{
    public function test_a_super_admin_can_view_the_team_page(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/team')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Team/Index'));
    }

    public function test_a_super_admin_can_view_a_staff_members_detail_page(): void
    {
        $developer = $this->developer();

        $this->actingAs($this->superAdmin())
            ->get("/portal/admin/team/{$developer->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Team/Show')
                ->where('member.id', $developer->id)
                ->where('role', 'Developer'));
    }

    public function test_a_client_users_detail_page_is_not_reachable_through_the_team_endpoint(): void
    {
        $clientUser = $this->clientUser();

        $this->actingAs($this->superAdmin())
            ->get("/portal/admin/team/{$clientUser->id}")
            ->assertNotFound();
    }

    public function test_an_admin_cannot_reach_team_administration(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/team')
            ->assertForbidden();
    }

    public function test_a_developer_cannot_reach_team_administration(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/team')
            ->assertForbidden();
    }

    public function test_a_client_cannot_reach_team_administration(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/team')
            ->assertForbidden();
    }

    public function test_a_super_admin_can_invite_a_developer(): void
    {
        Notification::fake();

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/team/invite', [
                'email' => 'newdev@example.com',
                'role' => 'Developer',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('invitations', [
            'email' => 'newdev@example.com',
            'role' => 'Developer',
            'client_id' => null,
        ]);
        Notification::assertSentOnDemand(StaffInvitedNotification::class);
    }

    public function test_inviting_an_existing_email_fails_validation(): void
    {
        $existing = $this->admin();

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/team/invite', [
                'email' => $existing->email,
                'role' => 'Developer',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_accepting_a_staff_invitation_creates_a_user_with_the_correct_role_and_no_client(): void
    {
        $admin = $this->superAdmin();
        [$invitation, $rawToken] = app(InvitationService::class)
            ->create('accepted-staff@example.com', 'Project Manager', $admin);

        $this->post("/invitations/{$rawToken}/accept", [
            'name' => 'New PM',
            'password' => 'a-real-password',
            'password_confirmation' => 'a-real-password',
        ])->assertRedirect();

        $user = User::where('email', 'accepted-staff@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->client_id);
        $this->assertTrue($user->hasRole('Project Manager'));
    }

    public function test_a_super_admin_can_revoke_a_pending_staff_invitation(): void
    {
        $admin = $this->superAdmin();
        [$invitation] = app(InvitationService::class)
            ->create('revoke-me@example.com', 'Developer', $admin);

        $this->actingAs($admin)
            ->delete("/portal/admin/team/invitations/{$invitation->id}")
            ->assertRedirect();

        $this->assertNotNull($invitation->fresh()->revoked_at);
    }

    public function test_a_client_invitation_cannot_be_revoked_through_the_team_endpoint(): void
    {
        $admin = $this->superAdmin();
        $client = Client::factory()->create();
        [$invitation] = app(InvitationService::class)
            ->create('client-invite@example.com', 'Client', $admin, $client->id);

        $this->actingAs($admin)
            ->delete("/portal/admin/team/invitations/{$invitation->id}")
            ->assertNotFound();
    }

    public function test_a_super_admin_can_change_another_staff_members_role(): void
    {
        $superAdmin = $this->superAdmin();
        $developer = $this->developer();

        $this->actingAs($superAdmin)
            ->put("/portal/admin/team/{$developer->id}/role", ['role' => 'Admin'])
            ->assertRedirect();

        $this->assertTrue($developer->fresh()->hasRole('Admin'));
        $this->assertFalse($developer->fresh()->hasRole('Developer'));
    }

    public function test_the_last_super_admin_cannot_be_demoted(): void
    {
        $onlySuperAdmin = $this->superAdmin();

        $this->actingAs($onlySuperAdmin)
            ->put("/portal/admin/team/{$onlySuperAdmin->id}/role", ['role' => 'Admin'])
            ->assertSessionHas('error');

        $this->assertTrue($onlySuperAdmin->fresh()->hasRole('Super Admin'));
    }

    public function test_a_super_admin_can_deactivate_another_staff_member(): void
    {
        $superAdmin = $this->superAdmin();
        $developer = $this->developer();

        $this->actingAs($superAdmin)
            ->patch("/portal/admin/team/{$developer->id}/active")
            ->assertRedirect();

        $this->assertFalse($developer->fresh()->is_active);
    }

    public function test_a_deactivated_staff_member_cannot_log_in(): void
    {
        $developer = $this->developer();
        $developer->forceFill(['password' => bcrypt('a-real-password'), 'is_active' => false])->save();

        $this->post('/login', ['email' => $developer->email, 'password' => 'a-real-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivating_a_user_ends_their_active_session_on_their_next_request(): void
    {
        $developer = $this->developer();

        $this->actingAs($developer)->get('/portal')->assertOk();

        $developer->update(['is_active' => false]);

        $this->actingAs($developer)->get('/portal')->assertRedirect('/login');
    }

    public function test_a_super_admin_cannot_deactivate_their_own_account(): void
    {
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)
            ->patch("/portal/admin/team/{$superAdmin->id}/active")
            ->assertForbidden();

        $this->assertTrue($superAdmin->fresh()->is_active);
    }

    public function test_a_deactivated_super_admin_can_be_reactivated(): void
    {
        $activeSuperAdmin = $this->superAdmin();
        $deactivatedSuperAdmin = $this->superAdmin();
        $deactivatedSuperAdmin->update(['is_active' => false]);

        $this->actingAs($activeSuperAdmin)
            ->patch("/portal/admin/team/{$deactivatedSuperAdmin->id}/active")
            ->assertRedirect();

        $this->assertTrue($deactivatedSuperAdmin->fresh()->is_active);
    }

    public function test_an_admin_cannot_change_staff_roles_or_deactivate_anyone(): void
    {
        $admin = $this->admin();
        $developer = $this->developer();

        $this->actingAs($admin)
            ->put("/portal/admin/team/{$developer->id}/role", ['role' => 'Admin'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch("/portal/admin/team/{$developer->id}/active")
            ->assertForbidden();
    }
}
