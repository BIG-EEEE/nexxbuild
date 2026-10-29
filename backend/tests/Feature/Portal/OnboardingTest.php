<?php

namespace Tests\Feature\Portal;

class OnboardingTest extends PortalTestCase
{
    public function test_an_un_onboarded_client_sees_the_onboarding_screen(): void
    {
        $user = $this->clientUser();

        $this->actingAs($user)
            ->get('/portal/onboarding')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Client/Onboarding'));
    }

    public function test_completing_onboarding_sets_onboarded_at_and_redirects_to_dashboard(): void
    {
        $user = $this->clientUser();

        $this->actingAs($user)
            ->post('/portal/onboarding', ['name' => 'Updated Name'])
            ->assertRedirect('/portal');

        $user->refresh();
        $this->assertNotNull($user->onboarded_at);
        $this->assertSame('Updated Name', $user->name);
    }

    public function test_an_already_onboarded_client_is_redirected_away_from_onboarding(): void
    {
        $user = $this->clientUser();
        $user->forceFill(['onboarded_at' => now()])->save();

        $this->actingAs($user)
            ->get('/portal/onboarding')
            ->assertRedirect('/portal');
    }

    public function test_a_staff_member_is_redirected_away_from_onboarding(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/onboarding')
            ->assertRedirect('/portal');
    }
}
