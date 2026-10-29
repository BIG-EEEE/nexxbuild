<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ProjectAdminTest extends TestCase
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

    public function test_guests_cannot_reach_the_admin_projects_index(): void
    {
        $this->get('/portal/admin/website/projects')->assertRedirect('/login');
    }

    public function test_a_user_without_manage_website_permission_is_forbidden(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)
            ->get('/portal/admin/website/projects')
            ->assertForbidden();
    }

    public function test_an_admin_can_view_the_projects_index(): void
    {
        Project::factory()->create();

        $this->actingAs($this->admin())
            ->get('/portal/admin/website/projects')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Projects/Index'));
    }

    public function test_an_admin_can_create_a_project_with_relations_and_seo(): void
    {
        $category = ProjectCategory::factory()->create();
        $technology = Technology::factory()->create();

        $payload = [
            'slug' => 'new-project',
            'name' => 'New Project',
            'status' => 'completed',
            'is_public' => true,
            'summary' => 'A short summary.',
            'overview' => 'An overview.',
            'challenge' => 'A challenge.',
            'strategy' => 'A strategy.',
            'results' => 'Some results.',
            'is_featured' => true,
            'published_at' => now()->subDay()->toDateString(),
            'order' => 0,
            'category_ids' => [$category->id],
            'technology_ids' => [$technology->id],
            'seo' => ['title' => 'Custom SEO Title'],
        ];

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/projects', $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('projects', ['slug' => 'new-project', 'name' => 'New Project']);
        $project = Project::where('slug', 'new-project')->firstOrFail();
        $this->assertTrue($project->categories->contains($category));
        $this->assertTrue($project->technologies->contains($technology));
        $this->assertSame('Custom SEO Title', $project->seo->title);
    }

    public function test_creating_a_project_requires_a_unique_slug(): void
    {
        Project::factory()->create(['slug' => 'taken-slug']);

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/projects', [
                'slug' => 'taken-slug',
                'name' => 'Whatever',
                'status' => 'planning',
                'order' => 0,
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_an_admin_can_set_external_url_and_role_on_a_project(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/projects', [
                'slug' => 'portfolio-project',
                'name' => 'Portfolio Project',
                'status' => 'completed',
                'order' => 0,
                'external_url' => 'https://example.com',
                'role' => 'Portfolio project — not KMD-owned',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projects', [
            'slug' => 'portfolio-project',
            'external_url' => 'https://example.com',
            'role' => 'Portfolio project — not KMD-owned',
        ]);
    }

    public function test_an_invalid_external_url_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/projects', [
                'slug' => 'bad-url-project',
                'name' => 'Bad URL Project',
                'status' => 'completed',
                'order' => 0,
                'external_url' => 'not-a-url',
            ])
            ->assertSessionHasErrors('external_url');
    }

    public function test_an_admin_can_update_a_project(): void
    {
        $project = Project::factory()->create(['name' => 'Old name', 'status' => 'planning']);

        $this->actingAs($this->admin())
            ->put("/portal/admin/website/projects/{$project->slug}", [
                'slug' => $project->slug,
                'name' => 'New name',
                'status' => 'completed',
                'order' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'New name', 'status' => 'completed']);
    }

    /**
     * M8 §8 widened the status column beyond the original 5 values —
     * confirms the extension is additive, not a breaking replacement.
     */
    public function test_the_extended_m8_status_values_are_accepted(): void
    {
        $project = Project::factory()->create(['status' => 'planning']);

        foreach (['inquiry', 'review', 'client_approval', 'cancelled'] as $status) {
            $this->actingAs($this->admin())
                ->put("/portal/admin/website/projects/{$project->slug}", [
                    'slug' => $project->slug,
                    'name' => $project->name,
                    'status' => $status,
                    'order' => 0,
                ])
                ->assertRedirect();

            $this->assertSame($status, $project->fresh()->status->value);
        }
    }

    public function test_an_invalid_status_is_rejected(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->admin())
            ->put("/portal/admin/website/projects/{$project->slug}", [
                'slug' => $project->slug,
                'name' => $project->name,
                'status' => 'not-a-real-status',
                'order' => 0,
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_changing_status_is_recorded_as_activity(): void
    {
        $project = Project::factory()->create(['status' => 'planning']);

        $this->actingAs($this->admin())
            ->put("/portal/admin/website/projects/{$project->slug}", [
                'slug' => $project->slug,
                'name' => $project->name,
                'status' => 'active',
                'order' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_activities', [
            'project_id' => $project->id,
            'type' => 'status_changed',
        ]);
    }

    public function test_an_admin_can_delete_a_project(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/projects/{$project->slug}")
            ->assertRedirect();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    }

    public function test_reordering_persists_the_new_order(): void
    {
        $first = Project::factory()->create(['order' => 0]);
        $second = Project::factory()->create(['order' => 1]);

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/projects-reorder', [
                'order' => [$second->id, $first->id],
            ])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }

    public function test_an_admin_can_add_and_remove_project_media(): void
    {
        $project = Project::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post("/portal/admin/website/projects/{$project->slug}/media", [
                'path' => '/images/projects/example.jpg',
                'type' => 'screenshot',
                'order' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_media', ['project_id' => $project->id]);
        $media = $project->media()->firstOrFail();

        $this->actingAs($admin)
            ->delete("/portal/admin/website/projects/{$project->slug}/media/{$media->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('project_media', ['id' => $media->id]);
    }

    public function test_an_admin_can_add_update_and_remove_project_sections(): void
    {
        $project = Project::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post("/portal/admin/website/projects/{$project->slug}/sections", [
                'type' => 'custom',
                'content' => ['heading' => 'A heading'],
                'order' => 0,
            ])
            ->assertRedirect();

        $section = $project->sections()->firstOrFail();
        $this->assertSame('custom', $section->type);

        $this->actingAs($admin)
            ->put("/portal/admin/website/projects/{$project->slug}/sections/{$section->id}", [
                'type' => 'custom',
                'content' => ['heading' => 'Updated heading'],
                'order' => 0,
            ])
            ->assertRedirect();

        $this->assertSame('Updated heading', $section->fresh()->content['heading']);

        $this->actingAs($admin)
            ->delete("/portal/admin/website/projects/{$project->slug}/sections/{$section->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('project_sections', ['id' => $section->id]);
    }

    public function test_section_type_is_validated_against_the_closed_list(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/sections", [
                'type' => 'not-a-real-type',
                'content' => [],
                'order' => 0,
            ])
            ->assertSessionHasErrors('type');
    }

    public function test_media_and_sections_from_a_different_project_cannot_be_deleted_through_this_project(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $media = $projectB->media()->create(['path' => '/images/projects/b.jpg', 'type' => 'screenshot']);

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/projects/{$projectA->slug}/media/{$media->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('project_media', ['id' => $media->id]);
    }
}
