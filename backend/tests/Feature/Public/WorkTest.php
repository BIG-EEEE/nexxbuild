<?php

namespace Tests\Feature\Public;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Technology;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_index_only_lists_published_public_projects(): void
    {
        Project::factory()->published()->create(['name' => 'Published One', 'order' => 0]);
        Project::factory()->unpublished()->create(['name' => 'Draft One']);
        Project::factory()->scheduled()->create(['name' => 'Future One']);

        $this->get('/work')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Work')
                ->has('projects', 1)
                ->where('projects.0.name', 'Published One')
            );
    }

    public function test_a_published_project_detail_page_is_reachable_by_slug(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'restrohq', 'name' => 'RestroHQ']);

        $technology = Technology::factory()->create(['name' => 'HTML']);
        $project->technologies()->attach($technology);
        $project->testimonials()->create([
            'author' => 'Real Client',
            'quote' => 'Great work.',
            'status' => 'published',
        ]);

        $this->get('/work/restrohq')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/WorkShow')
                ->where('project.slug', 'restrohq')
                ->has('project.technologies', 1)
                ->has('project.testimonials', 1)
            );
    }

    public function test_an_unpublished_project_is_not_publicly_reachable_even_by_direct_link(): void
    {
        $project = Project::factory()->unpublished()->create(['slug' => 'not-yet-live']);

        $this->get("/work/{$project->slug}")->assertNotFound();
    }

    public function test_a_scheduled_future_project_is_not_publicly_reachable(): void
    {
        $project = Project::factory()->scheduled()->create(['slug' => 'coming-soon']);

        $this->get("/work/{$project->slug}")->assertNotFound();
    }

    public function test_an_unknown_project_slug_404s(): void
    {
        $this->get('/work/does-not-exist')->assertNotFound();
    }

    public function test_work_index_only_shows_categories_and_services_with_public_projects(): void
    {
        $visibleCategory = ProjectCategory::factory()->create(['name' => 'Visible Category']);
        $hiddenCategory = ProjectCategory::factory()->create(['name' => 'Hidden Category']);

        $publicProject = Project::factory()->published()->create();
        $publicProject->categories()->attach($visibleCategory);

        $draftProject = Project::factory()->unpublished()->create();
        $draftProject->categories()->attach($hiddenCategory);

        $this->get('/work')
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories', 1)
                ->where('categories.0.name', 'Visible Category')
            );
    }

    public function test_a_project_only_shows_its_own_published_testimonials(): void
    {
        $project = Project::factory()->published()->create(['slug' => 'testimonial-scope-test']);
        $project->testimonials()->create(['author' => 'Visible', 'quote' => 'Yes', 'status' => 'published']);
        $project->testimonials()->create(['author' => 'Hidden', 'quote' => 'No', 'status' => 'draft']);

        // Unrelated testimonial belonging to a service, not this project.
        $service = Service::factory()->create();
        $service->testimonials()->create(['author' => 'Unrelated', 'quote' => 'N/A', 'status' => 'published']);

        $this->get('/work/testimonial-scope-test')
            ->assertInertia(fn (Assert $page) => $page
                ->has('project.testimonials', 1)
                ->where('project.testimonials.0.author', 'Visible')
            );
    }

    public function test_a_private_project_never_appears_in_next_previous_navigation(): void
    {
        $first = Project::factory()->published()->create(['slug' => 'first', 'order' => 0]);
        Project::factory()->unpublished()->create(['slug' => 'hidden-between', 'order' => 1]);
        $third = Project::factory()->published()->create(['slug' => 'third', 'order' => 2]);

        $this->get('/work/first')
            ->assertInertia(fn (Assert $page) => $page
                ->where('next.slug', 'third')
            );

        $this->get('/work/third')
            ->assertInertia(fn (Assert $page) => $page
                ->where('previous.slug', 'first')
            );

        $this->assertNotNull($first);
        $this->assertNotNull($third);
    }

    public function test_homepage_receives_a_projects_prop(): void
    {
        Project::factory()->published()->create();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->has('projects', 1)
            );
    }

    public function test_project_seo_payload_falls_back_to_summary(): void
    {
        Project::factory()->published()->create([
            'slug' => 'seo-fallback-test',
            'name' => 'SEO Fallback Test',
            'summary' => 'A concise summary for search engines.',
        ]);

        $this->get('/work/seo-fallback-test')
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.title', 'SEO Fallback Test')
                ->where('seo.description', 'A concise summary for search engines.')
            );
    }

    public function test_a_project_detail_page_exposes_external_url_and_role(): void
    {
        Project::factory()->published()->create([
            'slug' => 'external-project-test',
            'external_url' => 'https://example.com',
            'role' => 'Portfolio project',
        ]);

        $this->get('/work/external-project-test')
            ->assertInertia(fn (Assert $page) => $page
                ->where('project.external_url', 'https://example.com')
                ->where('project.role', 'Portfolio project')
            );
    }

    public function test_a_project_detail_page_exposes_its_assigned_clients_name(): void
    {
        $client = Client::factory()->create(['name' => 'Real Client Company']);
        Project::factory()->published()->create([
            'slug' => 'client-visible-test',
            'client_id' => $client->id,
            'role' => null,
        ]);

        $this->get('/work/client-visible-test')
            ->assertInertia(fn (Assert $page) => $page
                ->where('project.client.name', 'Real Client Company')
            );
    }

    public function test_about_page_only_lists_public_projects(): void
    {
        Project::factory()->published()->create(['name' => 'Visible Project']);
        Project::factory()->unpublished()->create(['name' => 'Hidden Project']);

        $this->get('/about')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/About')
                ->has('projects', 1)
                ->where('projects.0.name', 'Visible Project')
            );
    }
}
