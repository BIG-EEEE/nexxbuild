<?php

namespace Tests\Feature\Admin;

use App\Models\Faq;
use App\Models\HomepageSetting;
use App\Models\Project;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomepageSettingAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    public function test_an_admin_with_only_manage_website_is_forbidden(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)->get('/portal/admin/homepage')->assertForbidden();
    }

    public function test_a_super_admin_can_view_homepage_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/homepage')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Portal/Admin/Homepage/Edit'));
    }

    public function test_settings_persist(): void
    {
        $current = HomepageSetting::current();

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/homepage', [
                'hero_visible' => false,
                'work_visible' => true,
                'work_count' => 2,
                'trust_visible' => true,
                'capabilities_visible' => true,
                'process_visible' => true,
                'whykmd_visible' => true,
                'techwall_visible' => true,
                'products_visible' => true,
                'testimonials_visible' => true,
                'faq_visible' => true,
                'cta_visible' => true,
                'cta_heading' => 'Custom heading',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('homepage_settings', [
            'id' => $current->id,
            'hero_visible' => false,
            'work_count' => 2,
            'cta_heading' => 'Custom heading',
        ]);
    }

    public function test_hero_visibility_is_respected_publicly(): void
    {
        HomepageSetting::current()->update(['hero_visible' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('homepageSettings.hero_visible', false)
        );
    }

    public function test_selected_projects_are_respected_in_order(): void
    {
        $a = Project::factory()->published()->create(['name' => 'A']);
        $b = Project::factory()->published()->create(['name' => 'B']);
        $c = Project::factory()->published()->create(['name' => 'C']);

        HomepageSetting::current()->update(['work_project_ids' => [$c->id, $a->id]]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('projects', 2)
            ->where('projects.0.name', 'C')
            ->where('projects.1.name', 'A')
        );

        $this->assertNotNull($b->fresh());
    }

    public function test_unpublished_selected_project_is_silently_dropped(): void
    {
        $published = Project::factory()->published()->create();
        $draft = Project::factory()->unpublished()->create();

        HomepageSetting::current()->update(['work_project_ids' => [$published->id, $draft->id]]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('projects', 1));
    }

    public function test_selected_testimonials_are_respected(): void
    {
        $selected = Testimonial::factory()->create(['status' => 'published', 'author' => 'Selected']);
        Testimonial::factory()->create(['status' => 'published', 'is_featured' => true, 'author' => 'Not selected']);

        HomepageSetting::current()->update(['testimonial_ids' => [$selected->id]]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('testimonials', 1)
            ->where('testimonials.0.author', 'Selected')
        );
    }

    public function test_selected_faqs_are_respected(): void
    {
        $selected = Faq::factory()->create(['status' => 'published', 'question' => 'Selected?']);
        Faq::factory()->create(['status' => 'published', 'question' => 'Not selected?']);

        HomepageSetting::current()->update(['faq_ids' => [$selected->id]]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('faqs', 1)
            ->where('faqs.0.question', 'Selected?')
        );
    }

    public function test_work_count_limits_automatic_selection(): void
    {
        Project::factory()->published()->count(5)->create();

        HomepageSetting::current()->update(['work_count' => 2]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('projects', 2));
    }

    public function test_only_one_homepage_settings_row_ever_exists(): void
    {
        HomepageSetting::current();
        HomepageSetting::current();

        $this->assertDatabaseCount('homepage_settings', 1);
    }
}
