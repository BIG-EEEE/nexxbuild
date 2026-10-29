<?php

namespace Tests\Feature\Public;

use App\Models\PricingCategory;
use App\Models\PricingFeature;
use App\Models\PricingPlan;
use App\Models\PricingSetting;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PricingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_pricing_page_renders(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Public/Pricing'));
    }

    public function test_the_pricing_page_renders_gracefully_with_no_plans(): void
    {
        $this->get('/pricing')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('plans', 0));
    }

    public function test_only_active_categories_appear(): void
    {
        PricingCategory::factory()->create(['name' => 'Visible', 'is_active' => true, 'order' => 0]);
        PricingCategory::factory()->create(['name' => 'Hidden', 'is_active' => false, 'order' => 1]);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories', 1)
                ->where('categories.0.name', 'Visible')
            );
    }

    public function test_only_active_plans_appear(): void
    {
        PricingPlan::factory()->create(['name' => 'Visible Plan', 'is_active' => true]);
        PricingPlan::factory()->inactive()->create(['name' => 'Hidden Plan']);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page
                ->has('plans', 1)
                ->where('plans.0.name', 'Visible Plan')
            );
    }

    public function test_plans_are_returned_in_order(): void
    {
        PricingPlan::factory()->create(['name' => 'Second', 'order' => 1]);
        PricingPlan::factory()->create(['name' => 'First', 'order' => 0]);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page
                ->where('plans.0.name', 'First')
                ->where('plans.1.name', 'Second')
            );
    }

    public function test_plan_prices_are_included_per_currency(): void
    {
        $plan = PricingPlan::factory()->create();
        $plan->prices()->create(['currency' => 'GHS', 'amount' => 3500]);
        $plan->prices()->create(['currency' => 'USD', 'amount' => 300]);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page->has('plans.0.prices', 2));
    }

    public function test_a_plan_related_project_resolves(): void
    {
        $project = Project::factory()->published()->create(['name' => 'Real Project']);
        PricingPlan::factory()->create(['project_id' => $project->id]);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page->where('plans.0.project.name', 'Real Project'));
    }

    public function test_feature_ordering_is_respected(): void
    {
        $plan = PricingPlan::factory()->create();
        $second = PricingFeature::factory()->create(['name' => 'Second']);
        $first = PricingFeature::factory()->create(['name' => 'First']);

        $plan->features()->attach($second->id, ['is_included' => true, 'order' => 1]);
        $plan->features()->attach($first->id, ['is_included' => true, 'order' => 0]);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page
                ->where('plans.0.features.0.name', 'First')
                ->where('plans.0.features.1.name', 'Second')
            );
    }

    public function test_the_featured_plan_is_flagged(): void
    {
        PricingPlan::factory()->create(['name' => 'Regular', 'is_featured' => false, 'order' => 0]);
        PricingPlan::factory()->create(['name' => 'Recommended', 'is_featured' => true, 'order' => 1]);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page->where('plans.1.is_featured', true));
    }

    public function test_custom_quote_plans_carry_no_price_expectation(): void
    {
        PricingPlan::factory()->customQuote()->create(['name' => 'Enterprise']);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page->where('plans.0.price_display_mode', 'custom_quote'));
    }

    public function test_seo_payload_reflects_pricing_settings(): void
    {
        $settings = PricingSetting::current();
        $settings->seo()->create(['title' => 'Custom Pricing Title', 'description' => 'Custom description']);

        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.title', 'Custom Pricing Title')
                ->where('seo.description', 'Custom description')
            );
    }

    public function test_seo_payload_falls_back_when_no_override_set(): void
    {
        $this->get('/pricing')
            ->assertInertia(fn (Assert $page) => $page->where('seo.path', '/pricing'));
    }
}
