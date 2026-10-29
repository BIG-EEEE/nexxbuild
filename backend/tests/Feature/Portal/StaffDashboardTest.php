<?php

namespace Tests\Feature\Portal;

use App\Models\ContactSubmission;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectRequest;

/**
 * The M9 §7 operational command center — real data only, sections gated
 * per what the signed-in role can actually see.
 */
class StaffDashboardTest extends PortalTestCase
{
    public function test_my_work_summary_reflects_real_assignments_for_every_staff_role(): void
    {
        $developer = $this->developer();
        $project = Project::factory()->create();
        ProjectAssignment::factory()->for($project)->for($developer, 'user')->create();

        $response = $this->actingAs($developer)->get('/portal');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Portal/Dashboard')
            ->where('myWork.assignedProjectsCount', 1)
            ->where('activeProjects', null)
            ->where('pendingInquiries', null));
    }

    public function test_a_developer_with_no_assignments_sees_the_empty_state(): void
    {
        $response = $this->actingAs($this->developer())->get('/portal');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->where('myWork.assignedProjectsCount', 0));
    }

    public function test_a_project_manager_sees_active_projects_despite_lacking_manage_website(): void
    {
        Project::factory()->create(['status' => 'active']);

        $response = $this->actingAs($this->projectManager())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->has('activeProjects', 1)
            ->has('recentActivity'));
    }

    public function test_a_developer_does_not_see_manage_all_projects_sections(): void
    {
        Project::factory()->create(['status' => 'active']);

        $response = $this->actingAs($this->developer())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->where('activeProjects', null)
            ->where('openRequests', null)
            ->where('pendingInquiries', null)
            ->where('recentlyConvertedClients', null)
            ->where('upcomingMilestones', null));
    }

    public function test_pending_inquiries_and_converted_clients_only_show_for_view_clients_holders(): void
    {
        ContactSubmission::factory()->create();
        ContactSubmission::factory()->converted()->create();

        $response = $this->actingAs($this->admin())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->has('pendingInquiries', 1)
            ->has('recentlyConvertedClients', 1));
    }

    public function test_no_fake_metrics_appear_when_there_is_no_data(): void
    {
        $response = $this->actingAs($this->admin())->get('/portal');

        $response->assertInertia(fn ($page) => $page
            ->where('pendingInquiriesCount', 0)
            ->where('openRequestsCount', 0)
            ->has('activeProjects', 0)
            ->has('recentActivity', 0));
    }

    public function test_open_requests_needing_attention_are_real(): void
    {
        $project = Project::factory()->create();
        ProjectRequest::factory()->for($project)->create(['status' => 'open']);
        ProjectRequest::factory()->for($project)->create(['status' => 'resolved']);

        $response = $this->actingAs($this->admin())->get('/portal');

        $response->assertInertia(fn ($page) => $page->where('openRequestsCount', 1));
    }
}
