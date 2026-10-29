<?php

namespace Tests\Feature\Public;

use App\Models\ContactSubmission;
use App\Models\PricingPlan;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Security coverage for M7 §17/§30 — a submitted pricing_plan_id must
 * never be trusted blindly: it has to reference a real, currently-active
 * plan, not just any ID that happens to look plausible.
 */
class ContactPricingPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        // A submission notifies view-clients staff (M9 §12) — the
        // permission has to actually exist for that lookup to run.
        $this->seed(RolePermissionSeeder::class);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'message' => 'Interested in this plan.',
            'website' => '',
        ], $overrides);
    }

    public function test_a_real_active_plan_id_is_accepted_and_stored(): void
    {
        $plan = PricingPlan::factory()->create(['is_active' => true]);

        $this->post('/contact', $this->validPayload(['pricing_plan_id' => $plan->id]))
            ->assertRedirect()
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('contact_submissions', ['pricing_plan_id' => $plan->id]);
    }

    public function test_an_inactive_plan_id_is_rejected(): void
    {
        $plan = PricingPlan::factory()->inactive()->create();

        $this->post('/contact', $this->validPayload(['pricing_plan_id' => $plan->id]))
            ->assertSessionHasErrors('pricing_plan_id');

        $this->assertDatabaseCount('contact_submissions', 0);
    }

    public function test_a_nonexistent_plan_id_is_rejected(): void
    {
        $this->post('/contact', $this->validPayload(['pricing_plan_id' => 99999]))
            ->assertSessionHasErrors('pricing_plan_id');

        $this->assertDatabaseCount('contact_submissions', 0);
    }

    public function test_no_plan_id_is_perfectly_valid(): void
    {
        $this->post('/contact', $this->validPayload())
            ->assertRedirect()
            ->assertSessionDoesntHaveErrors();

        $submission = ContactSubmission::first();
        $this->assertNotNull($submission);
        $this->assertNull($submission->pricing_plan_id);
    }

    public function test_the_contact_page_resolves_a_valid_plan_slug_from_the_query_string(): void
    {
        $plan = PricingPlan::factory()->create(['slug' => 'starter', 'is_active' => true]);

        $this->get('/contact?plan=starter')
            ->assertInertia(fn ($page) => $page->where('selectedPlan.id', $plan->id));
    }

    public function test_the_contact_page_ignores_an_inactive_plan_slug(): void
    {
        PricingPlan::factory()->inactive()->create(['slug' => 'retired']);

        $this->get('/contact?plan=retired')
            ->assertInertia(fn ($page) => $page->where('selectedPlan', null));
    }

    public function test_the_contact_page_ignores_a_nonexistent_plan_slug(): void
    {
        $this->get('/contact?plan=does-not-exist')
            ->assertInertia(fn ($page) => $page->where('selectedPlan', null));
    }
}
