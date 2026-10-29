<?php

namespace Tests\Feature\Portal;

use Illuminate\Support\Facades\Hash;

class ProfileTest extends PortalTestCase
{
    public function test_any_portal_user_can_view_their_profile(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/profile')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Profile/Edit'));

        $this->actingAs($this->admin())
            ->get('/portal/profile')
            ->assertOk();
    }

    public function test_a_user_can_update_their_name(): void
    {
        $user = $this->clientUser();

        $this->actingAs($user)
            ->put('/portal/profile', ['name' => 'New Name'])
            ->assertRedirect();

        $this->assertSame('New Name', $user->fresh()->name);
    }

    public function test_a_user_can_change_their_password_with_the_correct_current_password(): void
    {
        $user = $this->clientUser();

        $this->actingAs($user)
            ->put('/portal/profile/password', [
                'current_password' => 'password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_the_wrong_current_password_is_rejected(): void
    {
        $user = $this->clientUser();

        $this->actingAs($user)
            ->put('/portal/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertSessionHasErrors('current_password');
    }
}
