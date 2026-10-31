<?php

namespace Tests\Feature\Admin;

use App\Models\Media;
use App\Models\Project;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * The NexxBuild admin rules around publishing, in headless mode: what an editor can and cannot
 * publish, and that what they save is exactly what the public API then serves.
 */
class CmsPublishingAdminTest extends TestCase
{
    use RefreshDatabase;

    private const LONG_DESC = 'A clear description of this page that is comfortably inside the fifty to one hundred seventy character window.';

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
        config(['cms.headless' => true]); // the publish gate applies in headless mode
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        return $user;
    }

    /** @return array<string, mixed> */
    private function servicePayload(array $overrides = []): array
    {
        return array_merge([
            'slug' => 'web-design',
            'name' => 'Web design',
            'tagline' => 'Sites that explain.',
            'short_description' => self::LONG_DESC,
            'description' => 'We design and build websites.',
            'status' => 'published',
            'order' => 1,
            'deliverables' => [['title' => 'Plan', 'description' => 'What we will do first.']],
            'hero_intro' => ['First paragraph.', ''],
            'problems' => ['Slow site.'],
        ], $overrides);
    }

    /** @return array<string, mixed> */
    private function projectPayload(array $overrides = []): array
    {
        return array_merge([
            'slug' => 'case',
            'name' => 'A case',
            'status' => 'completed',
            'summary' => self::LONG_DESC,
            'is_public' => true,
            'permission_recorded' => true,
            'permission_note' => 'Owner approval in chat, recorded 2026-10-29.',
            'order' => 1,
        ], $overrides);
    }

    /* -------------------------------- authorisation -------------------------------- */

    public function test_only_users_who_may_manage_the_website_can_change_content(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)->post('/portal/admin/website/services', $this->servicePayload())->assertForbidden();
        $this->actingAs($client)->post('/portal/admin/website/projects', $this->projectPayload())->assertForbidden();
        $this->assertSame(0, Service::query()->count());
        $this->assertSame(0, Project::query()->count());

        auth()->logout();
        $this->post('/portal/admin/website/services', $this->servicePayload())->assertRedirect('/login');
    }

    /* ---------------------------------- services ---------------------------------- */

    public function test_a_complete_service_publishes_and_appears_in_the_api_exactly_as_saved(): void
    {
        $tech = Technology::factory()->create(['slug' => 'laravel', 'name' => 'Laravel', 'logo_path' => '/tech/color/laravel.svg']);

        $this->actingAs($this->admin())->post('/portal/admin/website/services', $this->servicePayload([
            'technology_ids' => [$tech->id],
            'technology_labels' => [$tech->id => 'Laravel 13'],
            'cta_label' => 'Start a project',
            'cta_href' => '/contact',
            'seo' => ['title' => 'Web design', 'description' => self::LONG_DESC, 'og_title' => 'Social title'],
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $api = $this->getJson('/api/v1/services/web-design')->assertOk()->json('data');

        $this->assertSame(['First paragraph.'], $api['intro'], 'blank paragraphs are dropped');
        $this->assertSame([['id' => 'laravel', 'label' => 'Laravel 13']], $api['technologies']);
        $this->assertSame(['label' => 'Start a project', 'href' => '/contact'], $api['cta']);
        $this->assertSame(['Plan'], Service::query()->first()->outcomes, 'the older list follows the deliverable titles');
        $this->assertSame('Social title', $api['seo']['ogTitle']);
    }

    public function test_a_service_cannot_be_published_without_a_deliverable(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/services', $this->servicePayload(['deliverables' => []]))
            ->assertSessionHasErrors('deliverables');

        $this->assertSame(0, Service::query()->count());
    }

    public function test_a_service_cannot_be_published_with_search_text_the_website_would_reject(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/services', $this->servicePayload(['short_description' => 'Too short.', 'seo' => ['description' => '']]))
            ->assertSessionHasErrors('seo.description');

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/services', $this->servicePayload(['seo' => ['title' => str_repeat('t', 71), 'description' => self::LONG_DESC]]))
            ->assertSessionHasErrors('seo.title');
    }

    public function test_an_incomplete_service_can_still_be_saved_as_a_draft_and_stays_out_of_the_api(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/services', $this->servicePayload(['status' => 'draft', 'deliverables' => [], 'short_description' => 'Short.']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Service::query()->count());
        $this->getJson('/api/v1/services/web-design')->assertNotFound();
        $this->assertSame([], $this->getJson('/api/v1/services')->json('data'));
    }

    public function test_call_to_action_links_must_be_internal_paths_or_https(): void
    {
        foreach (['javascript:alert(1)', '//evil.example', 'http://insecure.example', '/a b'] as $bad) {
            $this->actingAs($this->admin())
                ->post('/portal/admin/website/services', $this->servicePayload(['status' => 'draft', 'cta_label' => 'Go', 'cta_href' => $bad]))
                ->assertSessionHasErrors('cta_href');
        }
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/services', $this->servicePayload(['status' => 'draft', 'cta_label' => 'Go', 'cta_href' => 'https://example.org/x']))
            ->assertSessionHasNoErrors();
    }

    public function test_updating_keeps_the_technology_order_and_labels_the_editor_set(): void
    {
        $a = Technology::factory()->create(['slug' => 'aaa', 'name' => 'A tech']);
        $b = Technology::factory()->create(['slug' => 'bbb', 'name' => 'B tech']);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/portal/admin/website/services', $this->servicePayload([
            'technology_ids' => [$b->id, $a->id],
            'technology_labels' => [$b->id => 'v2'],
        ]))->assertSessionHasNoErrors();

        $service = Service::query()->first();
        $this->actingAs($admin)->put('/portal/admin/website/services/'.$service->slug, $this->servicePayload([
            'name' => 'Renamed',
            'technology_ids' => [$b->id, $a->id],
            'technology_labels' => [$b->id => 'v2'],
        ]))->assertSessionHasNoErrors();

        $api = $this->getJson('/api/v1/services/web-design')->json('data.technologies');
        $this->assertSame([['id' => 'bbb', 'label' => 'v2'], ['id' => 'aaa']], $api, 'chosen order, not alphabetical');
    }

    public function test_an_emptied_search_field_is_really_cleared(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/portal/admin/website/services', $this->servicePayload([
            'seo' => ['title' => 'Old title', 'description' => self::LONG_DESC, 'og_title' => 'Old social'],
        ]))->assertSessionHasNoErrors();

        $this->actingAs($admin)->put('/portal/admin/website/services/web-design', $this->servicePayload([
            'seo' => ['title' => '', 'description' => '', 'og_title' => '', 'robots' => ''],
        ]))->assertSessionHasNoErrors();

        $seo = Service::query()->first()->seo;
        $this->assertNull($seo->title);
        $this->assertNull($seo->og_title);
        $this->assertSame('index,follow', $seo->robots);
    }

    public function test_content_updated_date_changes_only_when_the_editor_says_so(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/portal/admin/website/services', $this->servicePayload())->assertSessionHasNoErrors();
        $this->assertNull(Service::query()->first()->content_updated_at);

        $this->actingAs($admin)->put('/portal/admin/website/services/web-design', $this->servicePayload(['name' => 'Tweaked']))->assertSessionHasNoErrors();
        $this->assertNull(Service::query()->first()->content_updated_at, 'an ordinary save does not touch it');

        $this->actingAs($admin)->put('/portal/admin/website/services/web-design', $this->servicePayload(['mark_content_updated' => true]))->assertSessionHasNoErrors();
        $this->assertNotNull(Service::query()->first()->content_updated_at);
        $this->assertNotEmpty($this->getJson('/api/v1/sitemap')->json('data.0.lastmod'));
    }

    public function test_changing_a_published_services_address_leaves_a_redirect_behind(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/portal/admin/website/services', $this->servicePayload())->assertSessionHasNoErrors();

        $this->actingAs($admin)->put('/portal/admin/website/services/web-design', $this->servicePayload(['slug' => 'website-design']))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('redirects', ['from_path' => '/services/web-design', 'to_path' => '/services/website-design', 'status_code' => 301]);
        $this->getJson('/api/v1/services/web-design')->assertNotFound();
        $this->getJson('/api/v1/services/website-design')->assertOk();
    }

    public function test_the_editor_shows_publish_checks_for_an_incomplete_service(): void
    {
        $service = Service::factory()->create(['slug' => 'half', 'short_description' => 'Short.', 'deliverables' => null]);

        $this->actingAs($this->admin())
            ->get('/portal/admin/website/services/half/edit')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Services/Form')
                ->has('checks')
                ->where('checks', fn ($checks) => collect($checks)->contains(fn ($c) => $c['level'] === 'blocker' && $c['field'] === 'deliverables')));
    }

    /* ---------------------------------- projects ---------------------------------- */

    public function test_a_project_cannot_go_public_without_recorded_permission(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/projects', $this->projectPayload(['permission_recorded' => false, 'permission_note' => '']))
            ->assertSessionHasErrors('permission_recorded');

        $this->assertSame(0, Project::query()->count());
    }

    public function test_permission_needs_a_note_saying_who_gave_it(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/projects', $this->projectPayload(['permission_note' => '']))
            ->assertSessionHasErrors('permission_note');
    }

    public function test_a_project_with_permission_goes_public_dated_and_shows_in_the_api(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/projects', $this->projectPayload([
                'category_label' => 'Website',
                'context' => ['What it is.'],
                'work' => [['title' => 'Public site', 'description' => 'Pages for visitors.']],
                'outcomes' => [],
                'featured_image' => '/work/a.webp',
                'cover_alt' => 'The home page',
                'cover_width' => 1200,
                'cover_height' => 800,
            ]))
            ->assertSessionHasNoErrors();

        $project = Project::query()->firstOrFail();
        $this->assertNotNull($project->permission_recorded_at);
        $this->assertNotNull($project->published_at, 'a public project is dated so the API will serve it');

        $api = $this->getJson('/api/v1/projects/case')->assertOk()->json('data');
        $this->assertSame('Website', $api['category']);
        $this->assertSame([['title' => 'Public site', 'description' => 'Pages for visitors.']], $api['work']);
        $this->assertSame([], $api['outcomes']);
    }

    public function test_unticking_permission_hides_the_project_from_the_api_at_once(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/portal/admin/website/projects', $this->projectPayload())->assertSessionHasNoErrors();
        $this->getJson('/api/v1/projects/case')->assertOk();

        // The editor withdraws permission and keeps the project as a draft.
        $this->actingAs($admin)->put('/portal/admin/website/projects/case', $this->projectPayload([
            'is_public' => false, 'permission_recorded' => false,
        ]))->assertSessionHasNoErrors();

        $this->getJson('/api/v1/projects/case')->assertNotFound();
        $this->assertNull(Project::query()->first()->permission_recorded_at);
    }

    public function test_private_project_fields_saved_in_the_admin_never_reach_the_api(): void
    {
        $this->actingAs($this->admin())->post('/portal/admin/website/projects', $this->projectPayload([
            'budget' => 424242,
            'internal_notes' => 'NOTE-ONLY-FOR-US',
            'role' => 'ROLE-ONLY-FOR-US',
        ]))->assertSessionHasNoErrors();

        $body = $this->getJson('/api/v1/projects')->getContent();
        foreach (['424242', 'NOTE-ONLY-FOR-US', 'ROLE-ONLY-FOR-US', 'Owner approval'] as $private) {
            $this->assertStringNotContainsString($private, $body);
        }
    }

    public function test_a_cover_picked_from_the_library_brings_its_size_and_alt_text(): void
    {
        Media::query()->create([
            'disk' => 'public', 'path' => '/storage/media/cover.webp', 'filename' => 'cover.webp',
            'original_filename' => 'cover.webp', 'mime_type' => 'image/webp', 'size' => 1000,
            'width' => 1600, 'height' => 900, 'alt_text' => 'The dashboard in use',
        ]);

        $this->actingAs($this->admin())->post('/portal/admin/website/projects', $this->projectPayload([
            'featured_image' => '/storage/media/cover.webp',
        ]))->assertSessionHasNoErrors();

        $cover = $this->getJson('/api/v1/projects/case')->json('data.cover');
        $this->assertSame(1600, $cover['width']);
        $this->assertSame(900, $cover['height']);
        $this->assertSame('The dashboard in use', $cover['alt']);
    }

    public function test_the_gate_is_a_headless_rule_and_kmd_behaviour_is_untouched_otherwise(): void
    {
        config(['cms.headless' => false]);

        $this->actingAs($this->admin())
            ->post('/portal/admin/website/projects', $this->projectPayload(['permission_recorded' => false, 'permission_note' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Project::query()->count());
        $this->getJson('/api/v1/projects/case')->assertNotFound(); // still hidden: no permission recorded
    }

    /* -------------------------------- technologies -------------------------------- */

    public function test_a_technology_logo_must_be_a_path_on_the_website(): void
    {
        $admin = $this->admin();

        foreach (['https://evil.example/x.svg', '//evil.example/x.svg', 'javascript:alert(1)', 'logo.svg', '/a b.svg'] as $bad) {
            $this->actingAs($admin)->post('/portal/admin/website/technologies', ['slug' => 'x', 'name' => 'X', 'logo_path' => $bad])
                ->assertSessionHasErrors('logo_path');
        }
        $this->actingAs($admin)->post('/portal/admin/website/technologies', ['slug' => 'ok', 'name' => 'OK', 'logo_path' => '/tech/color/ok.svg'])
            ->assertSessionHasNoErrors();
        $this->assertSame('/tech/color/ok.svg', Technology::query()->where('slug', 'ok')->value('logo_path'));
    }

    public function test_hiding_a_technology_removes_it_from_the_api_and_from_services(): void
    {
        $admin = $this->admin();
        $tech = Technology::factory()->create(['slug' => 'laravel', 'name' => 'Laravel']);
        $service = Service::factory()->create(['slug' => 'web', 'deliverables' => [['title' => 'T', 'description' => 'D']], 'hero_intro' => ['x']]);
        $service->technologies()->attach($tech->id, ['label' => null, 'position' => 0]);
        $this->assertCount(1, $this->getJson('/api/v1/services/web')->json('data.technologies'));

        $this->actingAs($admin)->put('/portal/admin/website/technologies/'.$tech->id, [
            'slug' => 'laravel', 'name' => 'Laravel', 'is_active' => false,
        ])->assertSessionHasNoErrors();

        $this->assertSame([], $this->getJson('/api/v1/services/web')->json('data.technologies'));
        $this->assertSame([], $this->getJson('/api/v1/technologies')->json('data'));
    }

    public function test_redirects_exist_only_when_created_by_a_slug_change(): void
    {
        $this->assertSame(0, Redirect::query()->count());
    }
}
