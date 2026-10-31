<?php

namespace Tests\Feature\Public;

use App\Models\PricingPlan;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServicePricingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_service_only_shows_its_own_active_related_plans(): void
    {
        $service = Service::factory()->create(['slug' => 'pricing-integration-test', 'status' => 'published']);

        $linkedActive = PricingPlan::factory()->create(['name' => 'Linked Active']);
        $linkedActive->services()->attach($service->id);

        $linkedInactive = PricingPlan::factory()->inactive()->create(['name' => 'Linked Inactive']);
        $linkedInactive->services()->attach($service->id);

        // Unrelated plan, linked to a different service — must not leak in.
        $otherService = Service::factory()->create(['status' => 'published']);
        $unrelated = PricingPlan::factory()->create(['name' => 'Unrelated']);
        $unrelated->services()->attach($otherService->id);

        $this->get('/services/pricing-integration-test')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('relatedPlans', 1)
                ->where('relatedPlans.0.name', 'Linked Active')
            );
    }

    public function test_a_service_with_no_linked_plans_still_renders(): void
    {
        $service = Service::factory()->create(['slug' => 'no-plans-service', 'status' => 'published']);

        $this->get('/services/no-plans-service')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('relatedPlans', 0));
    }
}
