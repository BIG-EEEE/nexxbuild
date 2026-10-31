<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ProjectCategoryAdminTest extends TestCase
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

    public function test_admin_can_create_and_delete_a_project_category(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/portal/admin/website/project-categories', [
                'slug' => 'e-commerce-builds',
                'name' => 'E-commerce Builds',
                'order' => 0,
            ])
            ->assertRedirect();

        $category = ProjectCategory::where('slug', 'e-commerce-builds')->firstOrFail();
        $this->assertDatabaseHas('project_categories', ['slug' => 'e-commerce-builds']);

        $this->actingAs($admin)
            ->delete("/portal/admin/website/project-categories/{$category->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('project_categories', ['id' => $category->id]);
    }

    public function test_a_non_admin_cannot_create_a_project_category(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)
            ->post('/portal/admin/website/project-categories', ['slug' => 'x', 'name' => 'X'])
            ->assertForbidden();

        $this->assertDatabaseMissing('project_categories', ['slug' => 'x']);
    }

    public function test_admin_can_scope_a_testimonial_to_a_project(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/testimonials', [
                'author' => 'Project Client',
                'quote' => 'They delivered exactly what we needed.',
                'status' => 'published',
                'is_featured' => false,
                'project_id' => $project->id,
            ])
            ->assertRedirect();

        $testimonial = $project->testimonials()->firstOrFail();
        $this->assertSame('Project Client', $testimonial->author);
        $this->assertSame(Project::class, $testimonial->testimonial_subject_type);
    }
}
