<?php

namespace Tests\Feature\Portal;

/**
 * The grouped sidebar (M10 §6/§11) filters purely on the `auth.permissions`
 * prop shared by HandleInertiaRequests — these tests pin down that the
 * data driving that filter is actually correct per role, since the
 * filtering itself lives in PortalLayout.tsx (not something PHPUnit can
 * exercise directly).
 */
class NavigationPermissionsTest extends PortalTestCase
{
    public function test_super_admin_receives_every_permission_the_nav_depends_on(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('manage-settings')
                && collect($permissions)->contains('manage-website')
                && collect($permissions)->contains('manage-all-projects')
                && collect($permissions)->contains('view-clients')));
    }

    public function test_a_developer_receives_none_of_the_platform_permissions(): void
    {
        $response = $this->actingAs($this->developer())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->where('auth.permissions', fn ($permissions) => ! collect($permissions)->contains('manage-settings')
                && ! collect($permissions)->contains('manage-website')
                && ! collect($permissions)->contains('manage-all-projects')
                && ! collect($permissions)->contains('view-clients')));
    }

    public function test_a_project_manager_receives_delivery_permissions_but_not_platform_ones(): void
    {
        $response = $this->actingAs($this->projectManager())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('manage-all-projects')
                && collect($permissions)->contains('view-clients')
                && ! collect($permissions)->contains('manage-website')
                && ! collect($permissions)->contains('manage-settings')));
    }

    public function test_an_admin_receives_website_permissions_but_not_settings(): void
    {
        $response = $this->actingAs($this->admin())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('manage-website')
                && ! collect($permissions)->contains('manage-settings')));
    }
}
