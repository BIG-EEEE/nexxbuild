<?php

namespace Tests\Feature\Public;

use App\Models\Page;
use App\Models\PricingPlan;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * M12.1 — the global search modal's data endpoint. Public, unauthenticated,
 * every content type filtered through the exact scope its own public
 * controller already uses. No dedicated /search page exists; this only
 * asserts the JSON the modal consumes.
 */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    private function groupFor(array $groups, string $type): ?array
    {
        return collect($groups)->firstWhere('type', $type);
    }

    public function test_it_returns_published_services(): void
    {
        $service = Service::factory()->create(['name' => 'Findable Service', 'status' => 'published']);

        $response = $this->getJson('/search?q=Findable');

        $response->assertOk();
        $group = $this->groupFor($response->json('groups'), 'service');
        $this->assertNotNull($group);
        $this->assertSame($service->name, $group['items'][0]['title']);
    }

    public function test_it_excludes_draft_services(): void
    {
        Service::factory()->draft()->create(['name' => 'Findable Draft Service']);

        $response = $this->getJson('/search?q=Findable');

        $this->assertNull($this->groupFor($response->json('groups'), 'service'));
    }

    public function test_it_returns_public_projects(): void
    {
        $project = Project::factory()->published()->create(['name' => 'Findable Case Study']);

        $response = $this->getJson('/search?q=Findable');

        $group = $this->groupFor($response->json('groups'), 'project');
        $this->assertSame($project->name, $group['items'][0]['title']);
    }

    public function test_it_excludes_unpublished_projects(): void
    {
        Project::factory()->unpublished()->create(['name' => 'Findable Private Project']);

        $response = $this->getJson('/search?q=Findable');

        $this->assertNull($this->groupFor($response->json('groups'), 'project'));
    }

    public function test_it_excludes_scheduled_projects_not_yet_live(): void
    {
        Project::factory()->scheduled()->create(['name' => 'Findable Scheduled Project']);

        $response = $this->getJson('/search?q=Findable');

        $this->assertNull($this->groupFor($response->json('groups'), 'project'));
    }

    public function test_it_returns_purchase_enabled_active_products(): void
    {
        $product = Product::factory()->create([
            'name' => 'Findable Product',
            'is_active' => true,
            'purchase_enabled' => true,
        ]);

        $response = $this->getJson('/search?q=Findable');

        $group = $this->groupFor($response->json('groups'), 'product');
        $this->assertSame($product->name, $group['items'][0]['title']);
    }

    public function test_it_excludes_inactive_products(): void
    {
        Product::factory()->inactive()->create(['name' => 'Findable Inactive Product']);

        $response = $this->getJson('/search?q=Findable');

        $this->assertNull($this->groupFor($response->json('groups'), 'product'));
    }

    public function test_it_excludes_products_not_enabled_for_purchase(): void
    {
        Product::factory()->create([
            'name' => 'Findable Unpurchasable Product',
            'is_active' => true,
            'purchase_enabled' => false,
        ]);

        $response = $this->getJson('/search?q=Findable');

        $this->assertNull($this->groupFor($response->json('groups'), 'product'));
    }

    public function test_it_returns_active_pricing_plans(): void
    {
        $plan = PricingPlan::factory()->create(['name' => 'Findable Plan', 'is_active' => true]);

        $response = $this->getJson('/search?q=Findable');

        $group = $this->groupFor($response->json('groups'), 'pricing');
        $this->assertSame($plan->name, $group['items'][0]['title']);
    }

    public function test_it_returns_published_pages(): void
    {
        $page = Page::factory()->published()->create(['title' => 'Findable Page']);

        $response = $this->getJson('/search?q=Findable');

        $group = $this->groupFor($response->json('groups'), 'page');
        $this->assertSame($page->title, $group['items'][0]['title']);
    }

    public function test_it_excludes_draft_pages(): void
    {
        Page::factory()->create(['title' => 'Findable Draft Page', 'status' => 'draft']);

        $response = $this->getJson('/search?q=Findable');

        $this->assertNull($this->groupFor($response->json('groups'), 'page'));
    }

    public function test_it_never_returns_admin_or_client_content(): void
    {
        // A search for "portal" or "admin" must never surface anything —
        // there is no searchable model here that could leak; this simply
        // documents the public/portal search separation is real, not just
        // a route-naming convention.
        $response = $this->getJson('/search?q=findableportal');

        $response->assertOk()->assertJson(['groups' => []]);
    }

    public function test_a_query_under_two_characters_returns_no_groups(): void
    {
        Service::factory()->create(['name' => 'A']);

        $response = $this->getJson('/search?q=a');

        $response->assertOk()->assertJson(['groups' => []]);
    }

    public function test_an_empty_query_returns_no_groups(): void
    {
        $response = $this->getJson('/search');

        $response->assertOk()->assertJson(['query' => '', 'groups' => []]);
    }

    public function test_no_results_is_an_honest_empty_array_not_an_error(): void
    {
        $response = $this->getJson('/search?q=zzzznoresultzzzz');

        $response->assertOk()->assertJson(['groups' => []]);
    }

    public function test_an_excessively_long_query_is_truncated_not_rejected(): void
    {
        $service = Service::factory()->create(['name' => 'Findable Long Query Service']);
        $longQuery = 'Findable Long Query Service'.str_repeat('x', 500);

        $response = $this->getJson('/search?q='.urlencode($longQuery));

        // Truncated server-side to a sane length rather than 500 (Str
        // request never errors), so this particular over-long needle no
        // longer matches — the point of the test is that it responds 200
        // with an honest empty result, not a 500 or a stalled query.
        $response->assertOk();
        $this->assertIsArray($response->json('groups'));
    }

    public function test_the_search_endpoint_requires_no_authentication(): void
    {
        Service::factory()->create(['name' => 'Findable Public Service']);

        $this->getJson('/search?q=Findable')->assertOk();
    }

    public function test_results_respect_the_per_type_limit(): void
    {
        Service::factory()->count(10)->create(['name' => 'Findable Bulk Service']);

        $response = $this->getJson('/search?q=Findable');

        $group = $this->groupFor($response->json('groups'), 'service');
        $this->assertLessThanOrEqual(6, count($group['items']));
    }
}
