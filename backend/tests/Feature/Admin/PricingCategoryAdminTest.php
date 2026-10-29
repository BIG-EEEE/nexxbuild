<?php

namespace Tests\Feature\Admin;

use App\Models\PricingCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PricingCategoryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        return $user;
    }

    public function test_guests_cannot_manage_pricing_categories(): void
    {
        $this->post('/portal/admin/pricing-categories', ['slug' => 'x', 'name' => 'X'])->assertRedirect('/login');
    }

    public function test_an_unauthorized_user_is_forbidden(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)
            ->post('/portal/admin/pricing-categories', ['slug' => 'x', 'name' => 'X'])
            ->assertForbidden();
    }

    public function test_an_admin_can_create_a_category(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-categories', ['slug' => 'websites', 'name' => 'Websites'])
            ->assertRedirect();

        $this->assertDatabaseHas('pricing_categories', ['slug' => 'websites', 'name' => 'Websites']);
    }

    public function test_slug_must_be_unique(): void
    {
        PricingCategory::factory()->create(['slug' => 'taken']);

        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-categories', ['slug' => 'taken', 'name' => 'Duplicate'])
            ->assertSessionHasErrors('slug');
    }

    public function test_an_admin_can_update_and_deactivate_a_category(): void
    {
        $category = PricingCategory::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin())
            ->put("/portal/admin/pricing-categories/{$category->slug}", [
                'slug' => $category->slug,
                'name' => $category->name,
                'is_active' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pricing_categories', ['id' => $category->id, 'is_active' => false]);
    }

    public function test_an_admin_can_delete_a_category(): void
    {
        $category = PricingCategory::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/pricing-categories/{$category->slug}")
            ->assertRedirect();

        $this->assertDatabaseMissing('pricing_categories', ['id' => $category->id]);
    }

    public function test_categories_can_be_reordered(): void
    {
        $first = PricingCategory::factory()->create(['order' => 0]);
        $second = PricingCategory::factory()->create(['order' => 1]);

        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-categories-reorder', ['order' => [$second->id, $first->id]])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }
}
