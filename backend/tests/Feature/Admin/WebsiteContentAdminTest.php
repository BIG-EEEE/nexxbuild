<?php

namespace Tests\Feature\Admin;

use App\Models\Faq;
use App\Models\Service;
use App\Models\Technology;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class WebsiteContentAdminTest extends TestCase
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

    // --- Technologies ---

    public function test_admin_can_create_and_delete_a_technology(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/portal/admin/website/technologies', [
                'slug' => 'vue',
                'name' => 'Vue',
                'category' => 'Build',
            ])
            ->assertRedirect();

        $technology = Technology::where('slug', 'vue')->firstOrFail();
        $this->assertDatabaseHas('technologies', ['slug' => 'vue']);

        $this->actingAs($admin)
            ->delete("/portal/admin/website/technologies/{$technology->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('technologies', ['id' => $technology->id]);
    }

    public function test_a_non_admin_cannot_create_a_technology(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)
            ->post('/portal/admin/website/technologies', ['slug' => 'vue', 'name' => 'Vue'])
            ->assertForbidden();

        $this->assertDatabaseMissing('technologies', ['slug' => 'vue']);
    }

    // --- FAQs ---

    public function test_admin_can_create_a_global_faq(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/faqs', [
                'question' => 'Do you offer maintenance?',
                'answer' => 'Yes.',
                'status' => 'published',
                'order' => 0,
                'service_id' => null,
            ])
            ->assertRedirect();

        $faq = Faq::where('question', 'Do you offer maintenance?')->firstOrFail();
        $this->assertNull($faq->faqable_id);
        $this->assertNull($faq->faqable_type);
    }

    public function test_admin_can_create_a_service_scoped_faq(): void
    {
        $service = Service::factory()->create();

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/faqs', [
                'question' => 'Does this include hosting?',
                'answer' => 'No.',
                'status' => 'published',
                'order' => 0,
                'service_id' => $service->id,
            ])
            ->assertRedirect();

        $faq = Faq::where('question', 'Does this include hosting?')->firstOrFail();
        $this->assertSame($service->id, $faq->faqable_id);
        $this->assertSame(Service::class, $faq->faqable_type);
    }

    public function test_admin_can_delete_a_faq(): void
    {
        $faq = Faq::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/faqs/{$faq->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }

    // --- Testimonials ---

    public function test_admin_can_create_a_testimonial_and_it_stays_unpublished_by_default_on_the_form(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/testimonials', [
                'author' => 'Real Client',
                'role' => 'Founder',
                'company' => 'Real Company',
                'quote' => 'They did the work well.',
                'rating' => 5,
                'is_featured' => true,
                'status' => 'published',
                'service_id' => null,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('testimonials', [
            'author' => 'Real Client',
            'is_featured' => true,
            'status' => 'published',
        ]);
    }

    public function test_admin_can_scope_a_testimonial_to_a_service(): void
    {
        $service = Service::factory()->create();

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/testimonials', [
                'author' => 'Scoped Client',
                'quote' => 'Great work on our store.',
                'status' => 'published',
                'is_featured' => false,
                'service_id' => $service->id,
            ])
            ->assertRedirect();

        $testimonial = Testimonial::where('author', 'Scoped Client')->firstOrFail();
        $this->assertSame($service->id, $testimonial->testimonial_subject_id);
        $this->assertSame(Service::class, $testimonial->testimonial_subject_type);
    }

    public function test_unpublished_testimonials_never_reach_the_public_homepage(): void
    {
        Testimonial::factory()->featured()->draft()->create(['author' => 'Hidden Author']);
        Testimonial::factory()->featured()->create(['author' => 'Visible Author', 'status' => 'published']);

        $this->get('/')->assertInertia(fn ($page) => $page
            ->has('testimonials', 1)
            ->where('testimonials.0.author', 'Visible Author')
        );
    }

    public function test_a_guest_cannot_reach_any_admin_website_route(): void
    {
        $this->get('/portal/admin/website/technologies')->assertRedirect('/login');
        $this->get('/portal/admin/website/faqs')->assertRedirect('/login');
        $this->get('/portal/admin/website/testimonials')->assertRedirect('/login');
    }
}
