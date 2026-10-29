<?php

namespace Tests\Feature\Portal\Client;

use App\Models\Client;
use App\Models\Project;
use Tests\Feature\Portal\PortalTestCase;

class DashboardTest extends PortalTestCase
{
    public function test_a_client_with_no_projects_sees_an_empty_state_not_fake_data(): void
    {
        $user = $this->clientUser();

        $response = $this->actingAs($user)->get('/portal');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Portal/Client/Dashboard')
            ->where('projects', []));
    }

    public function test_a_client_dashboard_only_shows_their_own_projects(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $ownProject = Project::factory()->create(['client_id' => $client->id, 'name' => 'Mine']);
        Project::factory()->create(['client_id' => Client::factory()->create()->id, 'name' => 'Not mine']);

        $response = $this->actingAs($user)->get('/portal');

        $response->assertOk();
        $response->assertSee('Mine');
        $response->assertDontSee('Not mine');
    }

    public function test_staff_see_the_staff_dashboard_not_the_client_one(): void
    {
        $response = $this->actingAs($this->admin())->get('/portal');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Portal/Dashboard'));
    }
}
