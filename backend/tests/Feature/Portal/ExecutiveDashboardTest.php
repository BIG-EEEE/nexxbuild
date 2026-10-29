<?php

namespace Tests\Feature\Portal;

use App\Enums\InquiryStatus;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\ProjectRequest;

/**
 * The M10 §4 executive view — Super Admin only (gated on `manage-settings`,
 * never a hardcoded role check), real aggregates, no fabricated metrics.
 */
class ExecutiveDashboardTest extends PortalTestCase
{
    public function test_a_super_admin_sees_the_executive_dashboard(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/portal');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Portal/ExecutiveDashboard'));
    }

    public function test_an_admin_does_not_see_the_executive_dashboard(): void
    {
        $response = $this->actingAs($this->admin())->get('/portal');

        $response->assertInertia(fn ($page) => $page->component('Portal/Dashboard'));
    }

    public function test_a_project_manager_does_not_see_the_executive_dashboard(): void
    {
        $response = $this->actingAs($this->projectManager())->get('/portal');

        $response->assertInertia(fn ($page) => $page->component('Portal/Dashboard'));
    }

    public function test_a_developer_does_not_see_the_executive_dashboard(): void
    {
        $response = $this->actingAs($this->developer())->get('/portal');

        $response->assertInertia(fn ($page) => $page->component('Portal/Dashboard'));
    }

    public function test_a_client_never_receives_the_executive_dashboard(): void
    {
        $response = $this->actingAs($this->clientUser())->get('/portal');

        $response->assertInertia(fn ($page) => $page->component('Portal/Client/Dashboard'));
    }

    public function test_the_overview_reflects_real_counts(): void
    {
        ContactSubmission::factory()->create();
        ContactSubmission::factory()->status(InquiryStatus::New)->create();
        $client = Client::factory()->create();
        $project = Project::factory()->for($client)->create(['status' => 'active']);
        ProjectRequest::factory()->for($project)->create(['status' => 'open']);
        ProjectMilestone::factory()->for($project)->requiresApproval()->create();

        $response = $this->actingAs($this->superAdmin())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->where('overview.newInquiries', 2)
            ->where('overview.openRequests', 1)
            ->where('overview.activeProjects', 1)
            ->where('overview.pendingApprovals', 1)
            ->where('overview.activeClients', 1)
            ->has('inquiryPipeline', 6));
    }

    public function test_empty_state_has_no_fake_data(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->where('overview.newInquiries', 0)
            ->where('overview.activeProjects', 0)
            ->has('activeProjects', 0)
            ->has('recentActivity', 0));
    }

    public function test_quick_actions_reflect_real_permissions(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->where('canCreateProjects', true)
            ->where('canManageClients', true)
            ->where('canManageWebsite', true));
    }
}
