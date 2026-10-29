<?php

namespace Tests\Feature\Admin;

use App\Models\PricingFeature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PricingFeatureAdminTest extends TestCase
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

    public function test_an_unauthorized_user_is_forbidden(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)
            ->post('/portal/admin/pricing-features', ['name' => 'X'])
            ->assertForbidden();
    }

    public function test_an_admin_can_create_a_feature(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-features', [
                'name' => 'Responsive design',
                'icon' => 'Smartphone',
                'group' => 'Design',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pricing_features', ['name' => 'Responsive design', 'icon' => 'Smartphone']);
    }

    public function test_an_arbitrary_icon_key_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-features', ['name' => 'X', 'icon' => '<script>alert(1)</script>'])
            ->assertSessionHasErrors('icon');
    }

    public function test_an_admin_can_update_a_feature(): void
    {
        $feature = PricingFeature::factory()->create();

        $this->actingAs($this->admin())
            ->put("/portal/admin/pricing-features/{$feature->id}", ['name' => 'Updated name'])
            ->assertRedirect();

        $this->assertDatabaseHas('pricing_features', ['id' => $feature->id, 'name' => 'Updated name']);
    }

    public function test_an_admin_can_delete_a_feature(): void
    {
        $feature = PricingFeature::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/pricing-features/{$feature->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('pricing_features', ['id' => $feature->id]);
    }

    public function test_features_can_be_reordered(): void
    {
        $first = PricingFeature::factory()->create(['order' => 0]);
        $second = PricingFeature::factory()->create(['order' => 1]);

        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-features-reorder', ['order' => [$second->id, $first->id]])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }
}
