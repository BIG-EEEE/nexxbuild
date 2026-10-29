<?php

namespace Tests\Feature\Admin;

use App\Models\Service;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ServiceAdminTest extends TestCase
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

    public function test_guests_cannot_reach_the_admin_services_index(): void
    {
        $this->get('/portal/admin/website/services')->assertRedirect('/login');
    }

    public function test_a_user_without_manage_website_permission_is_forbidden(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)
            ->get('/portal/admin/website/services')
            ->assertForbidden();
    }

    public function test_an_admin_can_view_the_services_index(): void
    {
        Service::factory()->create();

        $this->actingAs($this->admin())
            ->get('/portal/admin/website/services')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Services/Index'));
    }

    public function test_an_admin_can_create_a_service_with_technologies_and_seo(): void
    {
        $technology = Technology::factory()->create();

        $payload = [
            'slug' => 'new-service',
            'name' => 'New Service',
            'tagline' => 'A tagline',
            'short_description' => 'Short description',
            'description' => 'Full description',
            'problem' => 'The problem',
            'outcomes' => ['Outcome one', 'Outcome two'],
            'icon' => 'globe',
            'featured_image' => null,
            'status' => 'published',
            'is_featured' => true,
            'order' => 0,
            'technology_ids' => [$technology->id],
            'seo' => ['title' => 'Custom SEO Title'],
        ];

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/services', $payload)
            ->assertRedirect('/portal/admin/website/services');

        $this->assertDatabaseHas('services', ['slug' => 'new-service', 'name' => 'New Service']);
        $service = Service::where('slug', 'new-service')->firstOrFail();
        $this->assertTrue($service->technologies->contains($technology));
        $this->assertSame('Custom SEO Title', $service->seo->title);
    }

    public function test_creating_a_service_requires_a_unique_slug(): void
    {
        Service::factory()->create(['slug' => 'taken-slug']);

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/services', [
                'slug' => 'taken-slug',
                'name' => 'Whatever',
                'tagline' => 'x',
                'short_description' => 'x',
                'description' => 'x',
                'status' => 'draft',
                'order' => 0,
            ])
            ->assertSessionHasErrors('slug');
    }

    public function test_an_admin_can_update_a_service(): void
    {
        $service = Service::factory()->create(['name' => 'Old name', 'status' => 'draft']);

        $this->actingAs($this->admin())
            ->put("/portal/admin/website/services/{$service->slug}", [
                'slug' => $service->slug,
                'name' => 'New name',
                'tagline' => $service->tagline,
                'short_description' => $service->short_description,
                'description' => $service->description,
                'status' => 'published',
                'order' => 0,
            ])
            ->assertRedirect('/portal/admin/website/services');

        $this->assertDatabaseHas('services', ['id' => $service->id, 'name' => 'New name', 'status' => 'published']);
    }

    public function test_an_admin_can_delete_a_service(): void
    {
        $service = Service::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/services/{$service->slug}")
            ->assertRedirect('/portal/admin/website/services');

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_reordering_persists_the_new_order(): void
    {
        $first = Service::factory()->create(['order' => 0]);
        $second = Service::factory()->create(['order' => 1]);

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/services-reorder', [
                'order' => [$second->id, $first->id],
            ])
            ->assertRedirect();

        $this->assertSame(0, $second->fresh()->order);
        $this->assertSame(1, $first->fresh()->order);
    }
}
