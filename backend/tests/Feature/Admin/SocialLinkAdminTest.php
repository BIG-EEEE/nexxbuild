<?php

namespace Tests\Feature\Admin;

use App\Models\SocialLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SocialLinkAdminTest extends TestCase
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

    public function test_an_admin_with_only_manage_website_is_forbidden(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)->get('/portal/admin/settings/social-links')->assertForbidden();
    }

    public function test_a_super_admin_can_create_a_social_link(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/settings/social-links', [
                'label' => 'GitHub',
                'url' => 'https://github.com/example',
                'icon' => 'github',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('social_links', ['label' => 'GitHub', 'url' => 'https://github.com/example']);
    }

    public function test_an_invalid_url_is_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/settings/social-links', ['label' => 'GitHub', 'url' => 'not-a-url'])
            ->assertSessionHasErrors('url');
    }

    public function test_a_social_link_can_be_deactivated_and_updated(): void
    {
        $link = SocialLink::factory()->create(['is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->put("/portal/admin/settings/social-links/{$link->id}", [
                'label' => $link->label,
                'url' => $link->url,
                'is_active' => false,
                'order' => $link->order,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('social_links', ['id' => $link->id, 'is_active' => false]);
    }

    public function test_a_social_link_can_be_deleted(): void
    {
        $link = SocialLink::factory()->create();

        $this->actingAs($this->superAdmin())
            ->delete("/portal/admin/settings/social-links/{$link->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('social_links', ['id' => $link->id]);
    }

    public function test_social_links_can_be_reordered(): void
    {
        $first = SocialLink::factory()->create(['order' => 0]);
        $second = SocialLink::factory()->create(['order' => 1]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/settings/social-links-reorder', ['order' => [$second->id, $first->id]])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }

    public function test_only_active_social_links_are_shared_publicly_in_order(): void
    {
        SocialLink::factory()->create(['label' => 'Hidden', 'is_active' => false, 'order' => 0]);
        SocialLink::factory()->create(['label' => 'Second', 'is_active' => true, 'order' => 1]);
        SocialLink::factory()->create(['label' => 'First', 'is_active' => true, 'order' => 0]);

        $this->get('/')->assertInertia(fn ($page) => $page
            ->has('socialLinks', 2)
            ->where('socialLinks.0.label', 'First')
            ->where('socialLinks.1.label', 'Second')
        );
    }
}
