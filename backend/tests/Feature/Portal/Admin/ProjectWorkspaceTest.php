<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectFile;
use App\Models\ProjectMilestone;
use App\Models\ProjectRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Portal\PortalTestCase;

/**
 * The M9 §4/§10 operational workspace — this is what makes the Developer
 * role's portal genuinely usable: real access to their own assigned
 * projects, and nothing else.
 */
class ProjectWorkspaceTest extends PortalTestCase
{
    public function test_an_assigned_developer_can_view_the_workspace(): void
    {
        $project = Project::factory()->create();
        $developer = $this->developer();
        ProjectAssignment::factory()->for($project)->for($developer, 'user')->create();

        $this->actingAs($developer)
            ->get("/portal/admin/projects/{$project->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Projects/Workspace')
                ->where('canManage', false));
    }

    public function test_an_unassigned_developer_cannot_view_the_workspace(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->developer())
            ->get("/portal/admin/projects/{$project->slug}")
            ->assertForbidden();
    }

    public function test_a_project_manager_can_view_any_workspace(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->projectManager())
            ->get("/portal/admin/projects/{$project->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('canManage', true));
    }

    public function test_a_client_cannot_view_the_staff_workspace(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->clientUser())
            ->get("/portal/admin/projects/{$project->slug}")
            ->assertForbidden();
    }

    public function test_an_assigned_developer_can_update_a_milestone_status(): void
    {
        $project = Project::factory()->create();
        $developer = $this->developer();
        ProjectAssignment::factory()->for($project)->for($developer, 'user')->create();
        $milestone = ProjectMilestone::factory()->for($project)->create(['status' => 'upcoming']);

        $this->actingAs($developer)
            ->patch("/portal/admin/projects/{$project->slug}/milestones/{$milestone->id}/status", [
                'status' => 'in_progress',
            ])
            ->assertRedirect();

        $this->assertSame('in_progress', $milestone->fresh()->status->value);
        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'milestone_status_changed',
        ]);
    }

    public function test_an_unassigned_developer_cannot_update_a_milestone_status(): void
    {
        $project = Project::factory()->create();
        $milestone = ProjectMilestone::factory()->for($project)->create(['status' => 'upcoming']);

        $this->actingAs($this->developer())
            ->patch("/portal/admin/projects/{$project->slug}/milestones/{$milestone->id}/status", [
                'status' => 'in_progress',
            ])
            ->assertForbidden();

        $this->assertSame('upcoming', $milestone->fresh()->status->value);
    }

    public function test_an_assigned_developer_cannot_create_or_delete_milestones(): void
    {
        $project = Project::factory()->create();
        $developer = $this->developer();
        ProjectAssignment::factory()->for($project)->for($developer, 'user')->create();
        $milestone = ProjectMilestone::factory()->for($project)->create();

        $this->actingAs($developer)
            ->post("/portal/admin/website/projects/{$project->slug}/milestones", [
                'title' => 'New milestone',
                'status' => 'upcoming',
            ])
            ->assertForbidden();

        $this->actingAs($developer)
            ->delete("/portal/admin/website/projects/{$project->slug}/milestones/{$milestone->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('project_milestones', ['id' => $milestone->id]);
    }

    public function test_an_assigned_developer_can_upload_a_file(): void
    {
        Storage::fake('local');

        $project = Project::factory()->create();
        $developer = $this->developer();
        ProjectAssignment::factory()->for($project)->for($developer, 'user')->create();

        $this->actingAs($developer)
            ->post("/portal/admin/website/projects/{$project->slug}/files", [
                'file' => UploadedFile::fake()->create('brief.pdf', 100),
                'category' => 'documents',
                'client_visible' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_files', ['project_id' => $project->id, 'uploaded_by' => $developer->id]);
    }

    /**
     * Regression test (M16 security audit, MEDIUM): project file uploads
     * previously had zero MIME/extension screening — any file type could
     * be attached as a "deliverable." These files are never web-served
     * directly (private disk, download-only), so this is defense in depth
     * against the private storage becoming a malware drop, not an RCE fix.
     */
    public function test_a_dangerous_executable_extension_is_rejected(): void
    {
        Storage::fake('local');

        $project = Project::factory()->create();
        $developer = $this->developer();
        ProjectAssignment::factory()->for($project)->for($developer, 'user')->create();

        $this->actingAs($developer)
            ->post("/portal/admin/website/projects/{$project->slug}/files", [
                'file' => UploadedFile::fake()->create('setup.exe', 100),
                'category' => 'documents',
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseMissing('project_files', ['project_id' => $project->id]);
    }

    public function test_an_assigned_developer_cannot_delete_a_file(): void
    {
        Storage::fake('local');

        $project = Project::factory()->create();
        $developer = $this->developer();
        ProjectAssignment::factory()->for($project)->for($developer, 'user')->create();
        $file = ProjectFile::factory()->for($project)->create();

        $this->actingAs($developer)
            ->delete("/portal/admin/website/projects/{$project->slug}/files/{$file->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('project_files', ['id' => $file->id]);
    }

    public function test_an_unassigned_developer_cannot_upload_a_file(): void
    {
        Storage::fake('local');

        $project = Project::factory()->create();

        $this->actingAs($this->developer())
            ->post("/portal/admin/website/projects/{$project->slug}/files", [
                'file' => UploadedFile::fake()->create('brief.pdf', 100),
                'category' => 'documents',
                'client_visible' => true,
            ])
            ->assertForbidden();
    }

    public function test_an_assigned_developer_can_triage_a_request_on_their_project(): void
    {
        $project = Project::factory()->create();
        $developer = $this->developer();
        ProjectAssignment::factory()->for($project)->for($developer, 'user')->create();
        $request = ProjectRequest::factory()->for($project)->create(['status' => 'open']);

        $this->actingAs($developer)
            ->get("/portal/admin/requests/{$request->id}")
            ->assertOk();

        $this->actingAs($developer)
            ->put("/portal/admin/requests/{$request->id}", [
                'status' => 'in_progress',
                'priority' => 'normal',
                'assigned_to' => null,
            ])
            ->assertRedirect();

        $this->assertSame('in_progress', $request->fresh()->status->value);
    }

    public function test_an_unassigned_developer_cannot_view_or_triage_a_request(): void
    {
        $project = Project::factory()->create();
        $request = ProjectRequest::factory()->for($project)->create(['status' => 'open']);

        $this->actingAs($this->developer())
            ->get("/portal/admin/requests/{$request->id}")
            ->assertForbidden();

        $this->actingAs($this->developer())
            ->put("/portal/admin/requests/{$request->id}", [
                'status' => 'in_progress',
                'priority' => 'normal',
            ])
            ->assertForbidden();
    }

    public function test_a_developer_cannot_see_the_cross_project_requests_queue(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/requests')
            ->assertForbidden();
    }

    public function test_a_project_manager_can_see_the_operational_projects_list(): void
    {
        Project::factory()->count(3)->create();

        $response = $this->actingAs($this->projectManager())->get('/portal/admin/projects');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Portal/Admin/Projects/OperationsIndex')
            ->has('projects', 3));
    }

    public function test_a_developer_cannot_see_the_operational_projects_list(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/projects')
            ->assertForbidden();
    }

    public function test_a_client_cannot_see_the_operational_projects_list(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/projects')
            ->assertForbidden();
    }
}
