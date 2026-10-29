<?php

namespace Tests\Feature\Admin;

use App\Models\TrustItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TrustItemAdminTest extends TestCase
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

        $this->actingAs($admin)->get('/portal/admin/trust-items')->assertForbidden();
    }

    public function test_a_super_admin_can_create_a_trust_item(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/trust-items', [
                'icon' => 'Package',
                'name' => 'Real proof',
                'description' => 'A real, verifiable claim.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('trust_items', ['name' => 'Real proof']);
    }

    public function test_an_arbitrary_icon_name_is_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/trust-items', [
                'icon' => '<script>alert(1)</script>',
                'name' => 'Bad icon',
                'description' => 'x',
            ])
            ->assertSessionHasErrors('icon');
    }

    public function test_a_trust_item_can_be_updated_and_deleted(): void
    {
        $item = TrustItem::factory()->create();

        $this->actingAs($this->superAdmin())
            ->put("/portal/admin/trust-items/{$item->id}", [
                'icon' => 'Zap',
                'name' => 'Updated name',
                'description' => $item->description,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('trust_items', ['id' => $item->id, 'name' => 'Updated name']);

        $this->actingAs($this->superAdmin())
            ->delete("/portal/admin/trust-items/{$item->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('trust_items', ['id' => $item->id]);
    }

    public function test_trust_items_can_be_reordered(): void
    {
        $first = TrustItem::factory()->create(['order' => 0]);
        $second = TrustItem::factory()->create(['order' => 1]);

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/trust-items-reorder', ['order' => [$second->id, $first->id]])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }

    public function test_only_active_trust_items_appear_publicly_in_order(): void
    {
        TrustItem::factory()->create(['name' => 'Hidden', 'is_active' => false, 'order' => 0]);
        TrustItem::factory()->create(['name' => 'Second', 'is_active' => true, 'order' => 1]);
        TrustItem::factory()->create(['name' => 'First', 'is_active' => true, 'order' => 0]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('trustItems', 2)
            ->where('trustItems.0.name', 'First')
            ->where('trustItems.1.name', 'Second')
        );
    }
}
