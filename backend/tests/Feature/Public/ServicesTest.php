<?php

namespace Tests\Feature\Public;

use App\Models\Faq;
use App\Models\Project;
use App\Models\Service;
use App\Models\Technology;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_index_only_lists_published_services(): void
    {
        Service::factory()->create(['name' => 'Published One', 'status' => 'published', 'order' => 0]);
        Service::factory()->draft()->create(['name' => 'Draft One']);
        Service::factory()->archived()->create(['name' => 'Archived One']);

        $this->get('/services')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Services')
                ->has('services', 1)
                ->where('services.0.name', 'Published One')
            );
    }

    public function test_a_published_service_detail_page_is_reachable_by_slug(): void
    {
        $service = Service::factory()->create([
            'slug' => 'wordpress-engineering',
            'name' => 'WordPress Engineering',
            'status' => 'published',
        ]);

        $technology = Technology::factory()->create(['name' => 'WordPress']);
        $service->technologies()->attach($technology);
        $service->faqs()->create([
            'question' => 'Will this work with my site?',
            'answer' => 'Yes.',
            'status' => 'published',
            'order' => 0,
        ]);

        $this->get('/services/wordpress-engineering')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/ServiceShow')
                ->where('service.slug', 'wordpress-engineering')
                ->has('service.technologies', 1)
                ->has('service.faqs', 1)
            );
    }

    public function test_a_draft_service_is_not_publicly_reachable_even_by_direct_link(): void
    {
        $service = Service::factory()->draft()->create(['slug' => 'not-yet-live']);

        $this->get("/services/{$service->slug}")->assertNotFound();
    }

    public function test_an_archived_service_is_not_publicly_reachable(): void
    {
        $service = Service::factory()->archived()->create(['slug' => 'retired-service']);

        $this->get("/services/{$service->slug}")->assertNotFound();
    }

    public function test_an_unknown_service_slug_404s(): void
    {
        $this->get('/services/does-not-exist')->assertNotFound();
    }

    public function test_a_service_only_shows_its_own_published_faqs(): void
    {
        $service = Service::factory()->create(['slug' => 'ecommerce-test', 'status' => 'published']);
        $service->faqs()->create(['question' => 'Visible?', 'answer' => 'Yes', 'status' => 'published', 'order' => 0]);
        $service->faqs()->create(['question' => 'Hidden?', 'answer' => 'No', 'status' => 'draft', 'order' => 1]);

        // Global FAQ, unrelated to this service — must not leak in.
        Faq::factory()->create(['question' => 'Global one?']);

        $this->get('/services/ecommerce-test')
            ->assertInertia(fn (Assert $page) => $page
                ->has('service.faqs', 1)
                ->where('service.faqs.0.question', 'Visible?')
            );
    }

    public function test_services_index_reports_only_public_project_counts(): void
    {
        $service = Service::factory()->create(['status' => 'published']);

        $publicProject = Project::factory()->published()->create();
        $publicProject->services()->attach($service);

        $draftProject = Project::factory()->unpublished()->create();
        $draftProject->services()->attach($service);

        $this->get('/services')
            ->assertInertia(fn (Assert $page) => $page
                ->where('services.0.projects_count', 1)
            );
    }

    public function test_a_service_only_shows_its_own_public_related_projects(): void
    {
        $service = Service::factory()->create(['slug' => 'related-projects-test', 'status' => 'published']);

        $relatedPublic = Project::factory()->published()->create(['name' => 'Related Public']);
        $relatedPublic->services()->attach($service);

        $relatedDraft = Project::factory()->unpublished()->create(['name' => 'Related Draft']);
        $relatedDraft->services()->attach($service);

        // Unrelated project, attached to a different service — must not leak in.
        $otherService = Service::factory()->create(['status' => 'published']);
        $unrelated = Project::factory()->published()->create(['name' => 'Unrelated']);
        $unrelated->services()->attach($otherService);

        $this->get('/services/related-projects-test')
            ->assertInertia(fn (Assert $page) => $page
                ->has('relatedProjects', 1)
                ->where('relatedProjects.0.name', 'Related Public')
            );
    }

    public function test_homepage_receives_services_technologies_faqs_and_testimonials_props(): void
    {
        Service::factory()->create(['status' => 'published']);
        Technology::factory()->create();
        Faq::factory()->create(['status' => 'published']);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->has('services', 1)
                ->has('technologies', 1)
                ->has('faqs', 1)
                ->has('testimonials')
            );
    }
}
