<?php

namespace Tests\Feature\Admin;

use App\Models\NavigationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class NavigationItemAdminTest extends TestCase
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

        $this->actingAs($admin)->get('/portal/admin/navigation')->assertForbidden();
    }

    public function test_a_super_admin_can_create_a_navigation_item(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/navigation', [
                'label' => 'Blog',
                'href' => '/blog',
                'group' => 'primary',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('navigation_items', ['label' => 'Blog', 'href' => '/blog', 'group' => 'primary']);
    }

    public function test_group_must_be_primary_or_footer(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/navigation', ['label' => 'Blog', 'href' => '/blog', 'group' => 'sidebar'])
            ->assertSessionHasErrors('group');
    }

    public function test_a_navigation_item_can_be_updated_and_deactivated(): void
    {
        $item = NavigationItem::factory()->create(['is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->put("/portal/admin/navigation/{$item->id}", [
                'label' => $item->label,
                'href' => $item->href,
                'group' => $item->group,
                'is_active' => false,
                'order' => $item->order,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('navigation_items', ['id' => $item->id, 'is_active' => false]);
    }

    public function test_a_navigation_item_can_be_deleted(): void
    {
        $item = NavigationItem::factory()->create();

        $this->actingAs($this->superAdmin())
            ->delete("/portal/admin/navigation/{$item->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('navigation_items', ['id' => $item->id]);
    }

    public function test_navigation_items_can_be_reordered(): void
    {
        $first = NavigationItem::factory()->create(['order' => 0]);
        $second = NavigationItem::factory()->create(['order' => 1]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/navigation-reorder', ['order' => [$second->id, $first->id]])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }

    public function test_only_active_items_are_shared_publicly_and_grouping_is_respected(): void
    {
        NavigationItem::factory()->create(['label' => 'Hidden', 'is_active' => false, 'group' => 'primary']);
        NavigationItem::factory()->create(['label' => 'Header Link', 'is_active' => true, 'group' => 'primary']);
        NavigationItem::factory()->create(['label' => 'Footer Link', 'is_active' => true, 'group' => 'footer']);

        $this->get('/')->assertInertia(fn ($page) => $page
            ->has('navigationItems', 2)
        );
    }
}
