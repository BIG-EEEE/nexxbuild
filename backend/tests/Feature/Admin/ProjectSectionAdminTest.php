<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ProjectSectionAdminTest extends TestCase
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

    /**
     * Regression test: a brand-new section is always created with empty
     * content (filled in afterward via its own edit form) — the "Add
     * block" button sends exactly this payload. This previously failed
     * validation on every single click, because Laravel's `required` rule
     * treats an empty array as missing, and the response (a redirect back
     * with flashed errors) looked identical to a success redirect with no
     * visible error anywhere in the UI.
     */
    public function test_a_new_section_can_be_added_with_empty_content(): void
    {
        $project = Project::factory()->create();

        $response = $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/sections", [
                'type' => 'metrics',
                'content' => [],
                'order' => 0,
            ]);

        $response->assertSessionDoesntHaveErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('project_sections', [
            'project_id' => $project->id,
            'type' => 'metrics',
        ]);
    }

    public function test_a_section_type_is_required(): void
    {
        $project = Project::factory()->create();

        $response = $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/sections", [
                'content' => [],
                'order' => 0,
            ]);

        $response->assertSessionHasErrors('type');
        $this->assertDatabaseCount('project_sections', 0);
    }

    public function test_a_section_can_be_updated_with_real_content(): void
    {
        $project = Project::factory()->create();
        $section = $project->sections()->create(['type' => 'metrics', 'content' => [], 'order' => 0]);

        $response = $this->actingAs($this->admin())
            ->put("/portal/admin/website/projects/{$project->slug}/sections/{$section->id}", [
                'type' => 'metrics',
                'content' => ['items' => [['metric' => '4x', 'label' => 'Growth']]],
                'order' => 0,
            ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('project_sections', ['id' => $section->id]);
        $this->assertNotEmpty($section->fresh()->content);
    }

    /**
     * A section can also legitimately be edited back down to empty
     * content (e.g. clearing all metric rows) — must not fail either.
     */
    public function test_a_section_can_be_updated_back_to_empty_content(): void
    {
        $project = Project::factory()->create();
        $section = $project->sections()->create([
            'type' => 'metrics',
            'content' => ['items' => [['metric' => '4x', 'label' => 'Growth']]],
            'order' => 0,
        ]);

        $response = $this->actingAs($this->admin())
            ->put("/portal/admin/website/projects/{$project->slug}/sections/{$section->id}", [
                'type' => 'metrics',
                'content' => [],
                'order' => 0,
            ]);

        $response->assertSessionDoesntHaveErrors();
    }

    public function test_a_section_belonging_to_a_different_project_cannot_be_updated(): void
    {
        $project = Project::factory()->create();
        $otherProject = Project::factory()->create();
        $section = $otherProject->sections()->create(['type' => 'metrics', 'content' => [], 'order' => 0]);

        $this->actingAs($this->admin())
            ->put("/portal/admin/website/projects/{$project->slug}/sections/{$section->id}", [
                'type' => 'metrics',
                'content' => [],
                'order' => 0,
            ])
            ->assertNotFound();
    }

    public function test_a_section_can_be_deleted(): void
    {
        $project = Project::factory()->create();
        $section = $project->sections()->create(['type' => 'metrics', 'content' => [], 'order' => 0]);

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/projects/{$project->slug}/sections/{$section->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('project_sections', ['id' => $section->id]);
    }

    public function test_sections_can_be_reordered(): void
    {
        $project = Project::factory()->create();
        $first = $project->sections()->create(['type' => 'metrics', 'content' => [], 'order' => 0]);
        $second = $project->sections()->create(['type' => 'timeline', 'content' => [], 'order' => 1]);

        $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/sections-reorder", [
                'order' => [$second->id, $first->id],
            ])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }
}
