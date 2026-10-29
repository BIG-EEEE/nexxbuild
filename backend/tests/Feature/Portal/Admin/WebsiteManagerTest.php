<?php

namespace Tests\Feature\Portal\Admin;

use Tests\Feature\Portal\PortalTestCase;

/**
 * The M10 §7/§27 Website Manager hub — an information-architecture layer
 * over existing M6 systems, gated the same way its underlying pages
 * already are.
 */
class WebsiteManagerTest extends PortalTestCase
{
    public function test_a_super_admin_sees_every_card(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/portal/admin/website-manager');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Portal/Admin/WebsiteManager/Index')
            ->where('canManageSettings', true));
    }

    public function test_an_admin_can_open_the_hub_but_lacks_settings_cards(): void
    {
        $response = $this->actingAs($this->admin())->get('/portal/admin/website-manager');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->where('canManageSettings', false));
    }

    public function test_a_project_manager_cannot_access_the_hub(): void
    {
        $this->actingAs($this->projectManager())
            ->get('/portal/admin/website-manager')
            ->assertForbidden();
    }

    public function test_a_developer_cannot_access_the_hub(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/website-manager')
            ->assertForbidden();
    }

    public function test_a_client_cannot_access_the_hub(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/website-manager')
            ->assertForbidden();
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get('/portal/admin/website-manager')->assertRedirect('/login');
    }
}
