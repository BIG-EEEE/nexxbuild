<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\Order;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectFile;
use App\Models\ProjectRequest;

/**
 * M12.1 — one search surface for staff and clients, scoped entirely
 * server-side inside PortalSearchService. Every test here asserts actual
 * scoping behaviour, not just a 200.
 */
class SearchTest extends PortalTestCase
{
    public function test_a_guest_cannot_reach_the_search_api(): void
    {
        $this->get('/portal/search-api?q=test')->assertRedirect('/login');
    }

    public function test_a_super_admin_finds_clients_orders_and_projects(): void
    {
        $client = Client::factory()->create(['name' => 'Acme Findable Co']);
        Order::factory()->create(['order_number' => 'KMD-FINDME-001', 'customer_name' => 'Someone Else']);
        $project = Project::factory()->create(['name' => 'Findable Website Rebuild']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $response->assertOk();
        $categories = collect($response->json('groups'))->pluck('category');
        $this->assertTrue($categories->contains('Clients'));
        $this->assertTrue($categories->contains('Projects'));

        $clientGroup = collect($response->json('groups'))->firstWhere('category', 'Clients');
        $this->assertSame($client->name, $clientGroup['items'][0]['title']);
    }

    public function test_a_developer_only_finds_assigned_projects(): void
    {
        $developer = $this->developer();
        $assignedProject = Project::factory()->create(['name' => 'Findable Assigned Project']);
        $otherProject = Project::factory()->create(['name' => 'Findable Unassigned Project']);
        ProjectAssignment::factory()->create(['project_id' => $assignedProject->id, 'user_id' => $developer->id]);

        $response = $this->actingAs($developer)->getJson('/portal/search-api?q=Findable');

        $projectGroup = collect($response->json('groups'))->firstWhere('category', 'Projects');
        $titles = collect($projectGroup['items'])->pluck('title');

        $this->assertTrue($titles->contains($assignedProject->name));
        $this->assertFalse($titles->contains($otherProject->name));
    }

    public function test_a_developer_cannot_see_client_or_order_results(): void
    {
        Client::factory()->create(['name' => 'Findable Client']);
        Order::factory()->create(['order_number' => 'KMD-FINDABLE-002']);

        $response = $this->actingAs($this->developer())->getJson('/portal/search-api?q=Findable');

        $categories = collect($response->json('groups'))->pluck('category');
        $this->assertFalse($categories->contains('Clients'));
        $this->assertFalse($categories->contains('Orders'));
    }

    public function test_a_project_manager_without_manage_orders_finds_no_order_results(): void
    {
        Order::factory()->create(['order_number' => 'KMD-FINDABLE-003']);

        $response = $this->actingAs($this->projectManager())->getJson('/portal/search-api?q=FINDABLE');

        $categories = collect($response->json('groups'))->pluck('category');
        $this->assertFalse($categories->contains('Orders'));
    }

    public function test_a_client_only_finds_their_own_data(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->for($client)->create(['name' => 'Findable Own Project']);
        $otherProject = Project::factory()->create(['name' => 'Findable Other Project']);

        $response = $this->actingAs($user)->getJson('/portal/search-api?q=Findable');

        $projectGroup = collect($response->json('groups'))->firstWhere('category', 'Projects');
        $titles = collect($projectGroup['items'])->pluck('title');

        $this->assertTrue($titles->contains($project->name));
        $this->assertFalse($titles->contains($otherProject->name));
    }

    public function test_a_client_finds_only_client_visible_files(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->for($client)->create();
        $visibleFile = ProjectFile::factory()->for($project)->create([
            'original_filename' => 'findable-visible.pdf',
            'client_visible' => true,
        ]);
        $hiddenFile = ProjectFile::factory()->for($project)->create([
            'original_filename' => 'findable-hidden.pdf',
            'client_visible' => false,
        ]);

        $response = $this->actingAs($user)->getJson('/portal/search-api?q=findable');

        $fileGroup = collect($response->json('groups'))->firstWhere('category', 'Files');
        $titles = collect($fileGroup['items'] ?? [])->pluck('title');

        $this->assertTrue($titles->contains($visibleFile->original_filename));
        $this->assertFalse($titles->contains($hiddenFile->original_filename));
    }

    public function test_a_client_never_sees_another_clients_requests(): void
    {
        $client = Client::factory()->create();
        $otherClient = Client::factory()->create();
        $user = $this->clientUser($client);
        $ownProject = Project::factory()->for($client)->create();
        $otherProject = Project::factory()->for($otherClient)->create();
        ProjectRequest::factory()->for($ownProject, 'project')->create(['title' => 'Findable Own Request']);
        ProjectRequest::factory()->for($otherProject, 'project')->create(['title' => 'Findable Other Request']);

        $response = $this->actingAs($user)->getJson('/portal/search-api?q=Findable');

        $requestGroup = collect($response->json('groups'))->firstWhere('category', 'Requests');
        $titles = collect($requestGroup['items'])->pluck('title');

        $this->assertTrue($titles->contains('Findable Own Request'));
        $this->assertFalse($titles->contains('Findable Other Request'));
    }

    public function test_empty_query_returns_no_groups(): void
    {
        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=');

        $response->assertOk()->assertJson(['groups' => []]);
    }
}
