<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\InstallationState;
use Tests\Feature\Portal\PortalTestCase;

class PlatformTest extends PortalTestCase
{
    public function test_a_super_admin_can_view_the_platform_hub(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Platform/Index'));
    }

    public function test_a_super_admin_can_view_the_readiness_checklist(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/readiness')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Platform/Readiness')
                ->has('checklist')
                ->where('isActivated', false));
    }

    public function test_a_super_admin_can_activate_the_platform(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->post('/portal/admin/platform/activate')
            ->assertRedirect();

        $this->assertTrue(InstallationState::isActivated());
        $this->assertSame($admin->id, InstallationState::current()?->activated_by);
    }

    public function test_a_super_admin_can_view_system_health(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/platform/health')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Platform/SystemHealth')
                ->has('checks')
                ->has('schedulerDiagnostics')
                ->has('serverRequirements'));
    }

    public function test_an_admin_without_manage_settings_cannot_reach_platform_pages(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/portal/admin/platform')->assertForbidden();
        $this->actingAs($admin)->get('/portal/admin/platform/readiness')->assertForbidden();
        $this->actingAs($admin)->get('/portal/admin/platform/health')->assertForbidden();
        $this->actingAs($admin)->get('/portal/admin/platform/license')->assertForbidden();
        $this->actingAs($admin)->post('/portal/admin/platform/activate')->assertForbidden();
    }

    public function test_a_client_cannot_reach_platform_pages(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/platform')
            ->assertForbidden();
    }
}
