<?php

namespace Tests\Feature;

use App\Models\LicenseState;
use Tests\Feature\Portal\PortalTestCase;

class RestrictDemoActionsTest extends PortalTestCase
{
    protected function tearDown(): void
    {
        config(['demo.enabled' => false]);

        parent::tearDown();
    }

    public function test_a_blocked_action_is_refused_when_demo_mode_is_enabled(): void
    {
        config(['demo.enabled' => true]);

        $before = LicenseState::current()->license_key;

        $this->actingAs($this->superAdmin())
            ->delete('/portal/admin/platform/license')
            ->assertRedirect()
            ->assertSessionHas('error', config('demo.blocked_message'));

        $this->assertSame($before, LicenseState::current()->fresh()->license_key);
    }

    public function test_a_blocked_action_works_normally_when_demo_mode_is_disabled(): void
    {
        config(['demo.enabled' => false]);

        $response = $this->actingAs($this->superAdmin())
            ->delete('/portal/admin/platform/license')
            ->assertRedirect();

        $this->assertNotSame(config('demo.blocked_message'), $response->getSession()->get('error'));
    }

    public function test_team_invitations_are_blocked_in_demo_mode(): void
    {
        config(['demo.enabled' => true]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/team/invite', [
                'email' => 'newstaff@example.com',
                'role' => 'Developer',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', config('demo.blocked_message'));

        $this->assertDatabaseMissing('invitations', ['email' => 'newstaff@example.com']);
    }

    public function test_get_requests_are_never_blocked_in_demo_mode(): void
    {
        config(['demo.enabled' => true]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/license')
            ->assertOk();
    }

    public function test_unlisted_routes_remain_unaffected_by_demo_mode(): void
    {
        config(['demo.enabled' => true]);

        $this->actingAs($this->admin())
            ->get('/portal')
            ->assertOk();
    }
}
