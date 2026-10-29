<?php

namespace Tests\Feature\Admin;

use App\Models\PricingFeature;
use App\Models\PricingPlan;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PricingPlanAdminTest extends TestCase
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

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'slug' => 'starter',
            'name' => 'Starter',
            'price_display_mode' => 'fixed',
            'is_active' => true,
        ], $overrides);
    }

    public function test_guests_cannot_reach_the_pricing_workspace(): void
    {
        $this->get('/portal/admin/pricing')->assertRedirect('/login');
    }

    public function test_an_unauthorized_user_is_forbidden(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)->get('/portal/admin/pricing')->assertForbidden();
    }

    public function test_an_admin_can_view_the_pricing_workspace(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/pricing')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Pricing/Index'));
    }

    public function test_an_admin_can_create_a_plan(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-plans', $this->validPayload())
            ->assertRedirect();

        $this->assertDatabaseHas('pricing_plans', ['slug' => 'starter', 'name' => 'Starter']);
    }

    public function test_creating_a_plan_requires_a_unique_slug(): void
    {
        PricingPlan::factory()->create(['slug' => 'starter']);

        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-plans', $this->validPayload())
            ->assertSessionHasErrors('slug');
    }

    public function test_an_invalid_price_display_mode_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-plans', $this->validPayload(['price_display_mode' => 'whatever']))
            ->assertSessionHasErrors('price_display_mode');
    }

    public function test_an_invalid_currency_code_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-plans', $this->validPayload([
                'prices' => [['currency' => 'XXX', 'amount' => 100]],
            ]))
            ->assertSessionHasErrors('prices.0.currency');
    }

    public function test_prices_are_persisted_per_currency(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-plans', $this->validPayload([
                'prices' => [
                    ['currency' => 'GHS', 'amount' => 3500],
                    ['currency' => 'USD', 'amount' => 300],
                ],
            ]))
            ->assertRedirect();

        $plan = PricingPlan::where('slug', 'starter')->firstOrFail();
        $this->assertDatabaseHas('pricing_plan_prices', ['pricing_plan_id' => $plan->id, 'currency' => 'GHS', 'amount' => 3500]);
        $this->assertDatabaseHas('pricing_plan_prices', ['pricing_plan_id' => $plan->id, 'currency' => 'USD', 'amount' => 300]);
    }

    public function test_custom_quote_mode_requires_no_price(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-plans', $this->validPayload(['price_display_mode' => 'custom_quote']))
            ->assertRedirect();

        $this->assertDatabaseHas('pricing_plans', ['slug' => 'starter', 'price_display_mode' => 'custom_quote']);
    }

    public function test_an_admin_can_update_and_deactivate_a_plan(): void
    {
        $plan = PricingPlan::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin())
            ->put("/portal/admin/pricing-plans/{$plan->slug}", $this->validPayload([
                'slug' => $plan->slug,
                'is_active' => false,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('pricing_plans', ['id' => $plan->id, 'is_active' => false]);
    }

    public function test_an_admin_can_delete_a_plan(): void
    {
        $plan = PricingPlan::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/pricing-plans/{$plan->slug}")
            ->assertRedirect();

        $this->assertDatabaseMissing('pricing_plans', ['id' => $plan->id]);
    }

    public function test_plans_can_be_reordered(): void
    {
        $first = PricingPlan::factory()->create(['order' => 0]);
        $second = PricingPlan::factory()->create(['order' => 1]);

        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-plans-reorder', ['order' => [$second->id, $first->id]])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }

    public function test_a_plan_can_be_linked_to_real_services(): void
    {
        $service = Service::factory()->create();

        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-plans', $this->validPayload(['service_ids' => [$service->id]]))
            ->assertRedirect();

        $plan = PricingPlan::where('slug', 'starter')->firstOrFail();
        $this->assertTrue($plan->services->contains($service));
    }

    public function test_an_invalid_service_id_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/pricing-plans', $this->validPayload(['service_ids' => [99999]]))
            ->assertSessionHasErrors('service_ids.0');
    }

    public function test_a_feature_can_be_attached_to_a_plan(): void
    {
        $plan = PricingPlan::factory()->create();
        $feature = PricingFeature::factory()->create();

        $this->actingAs($this->admin())
            ->post("/portal/admin/pricing-plans/{$plan->slug}/features", [
                'pricing_feature_id' => $feature->id,
                'is_included' => true,
            ])
            ->assertRedirect();

        $this->assertTrue($plan->features()->where('pricing_feature_id', $feature->id)->exists());
    }

    public function test_an_invalid_feature_id_is_rejected(): void
    {
        $plan = PricingPlan::factory()->create();

        $this->actingAs($this->admin())
            ->post("/portal/admin/pricing-plans/{$plan->slug}/features", ['pricing_feature_id' => 99999])
            ->assertSessionHasErrors('pricing_feature_id');
    }

    public function test_a_feature_can_be_detached_from_a_plan(): void
    {
        $plan = PricingPlan::factory()->create();
        $feature = PricingFeature::factory()->create();
        $plan->features()->attach($feature->id, ['is_included' => true]);

        $this->actingAs($this->admin())
            ->delete("/portal/admin/pricing-plans/{$plan->slug}/features/{$feature->id}")
            ->assertRedirect();

        $this->assertFalse($plan->features()->where('pricing_feature_id', $feature->id)->exists());
    }
}
