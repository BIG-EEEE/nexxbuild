<?php

namespace Tests\Feature\Admin;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SiteSettingAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    public function test_guests_cannot_reach_settings(): void
    {
        $this->get('/portal/admin/settings')->assertRedirect('/login');
    }

    public function test_an_admin_with_only_manage_website_is_forbidden(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)->get('/portal/admin/settings')->assertForbidden();
    }

    public function test_a_super_admin_can_view_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Settings/Edit')
                ->where('settings.brand_name', 'NexxBuild')
            );
    }

    public function test_a_super_admin_can_update_settings(): void
    {
        $current = SiteSetting::current();

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/settings', [
                'brand_name' => 'Test Studio',
                'short_name' => 'TS',
                'accent_color' => '#112233',
                'default_theme' => 'light',
                'allow_theme_toggle' => false,
                'seo_robots_default' => 'noindex,nofollow',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('site_settings', [
            'id' => $current->id,
            'brand_name' => 'Test Studio',
            'short_name' => 'TS',
            'accent_color' => '#112233',
            'default_theme' => 'light',
            'allow_theme_toggle' => false,
        ]);
    }

    public function test_invalid_accent_color_is_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/settings', [
                'brand_name' => 'Test Studio',
                'short_name' => 'TS',
                'accent_color' => 'not-a-color',
                'default_theme' => 'dark',
                'seo_robots_default' => 'index,follow',
            ])
            ->assertSessionHasErrors('accent_color');
    }

    public function test_settings_changes_are_reflected_on_the_public_homepage(): void
    {
        SiteSetting::current()->update(['brand_name' => 'Renamed Studio']);

        $this->get('/')
            ->assertInertia(fn ($page) => $page->where('siteSettings.brand_name', 'Renamed Studio'));
    }

    public function test_only_one_settings_row_ever_exists(): void
    {
        SiteSetting::current();
        SiteSetting::current();
        SiteSetting::current();

        $this->assertDatabaseCount('site_settings', 1);
    }
}
