<?php

namespace Tests\Feature\Api;

use App\Models\Faq;
use App\Models\NavigationItem;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Models\Technology;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public content API is the only door the website has into the CMS, so its tests are the
 * security tests of M5: what must never be returned, and exactly what may be.
 */
class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1';

    private function service(array $attrs = []): Service
    {
        return Service::factory()->create(array_merge([
            'deliverables' => [['title' => 'Plan', 'description' => 'What we will do.']],
            'hero_intro' => ['One paragraph.'],
        ], $attrs));
    }

    /** A project that passes every public gate. */
    private function publicProject(array $attrs = []): Project
    {
        return Project::factory()->published()->create(array_merge([
            'permission_recorded_at' => now()->subHour(),
            'category_label' => 'Website',
            'cover_alt' => 'Home page of the site',
            'cover_width' => 1200,
            'cover_height' => 800,
            'featured_image' => '/work/example.webp',
        ], $attrs));
    }

    /* ------------------------------ services ------------------------------ */

    public function test_only_published_services_are_listed_and_in_order(): void
    {
        $this->service(['slug' => 'b-service', 'name' => 'B', 'order' => 2]);
        $this->service(['slug' => 'a-service', 'name' => 'A', 'order' => 1]);
        $this->service(['slug' => 'draft-service', 'status' => 'draft']);
        $this->service(['slug' => 'archived-service', 'status' => 'archived']);

        $response = $this->getJson(self::API.'/services')->assertOk();

        $this->assertSame(['a-service', 'b-service'], array_column($response->json('data'), 'slug'));
        $response->assertJsonPath('meta.total', 2);
        $this->assertStringNotContainsString('draft-service', $response->getContent());
        $this->assertStringNotContainsString('archived-service', $response->getContent());
    }

    public function test_a_draft_service_is_a_neutral_404_identical_to_an_unknown_one(): void
    {
        $this->service(['slug' => 'secret-draft', 'status' => 'draft']);

        $draft = $this->getJson(self::API.'/services/secret-draft');
        $unknown = $this->getJson(self::API.'/services/does-not-exist');

        $draft->assertNotFound();
        $unknown->assertNotFound();
        $this->assertSame($unknown->getContent(), $draft->getContent());
        $this->assertSame(['message' => 'Not found.'], $draft->json());
    }

    public function test_a_service_has_exactly_the_documented_fields(): void
    {
        $service = $this->service([
            'slug' => 'web',
            'icon' => '/3d/icons/computer.webp',
            'process_steps' => [['title' => 'Plan', 'description' => 'First.']],
            'cta_label' => 'Start',
            'cta_href' => '/contact',
        ]);
        $service->seo()->create(['title' => 'Web', 'description' => str_repeat('d', 60)]);

        $data = $this->getJson(self::API.'/services/web')->assertOk()->json('data');

        $expected = [
            'slug', 'name', 'tier', 'order', 'summary', 'status', 'headline', 'intro', 'problems',
            'deliverables', 'technologies', 'faqs', 'relatedServices', 'seo', 'icon', 'process', 'cta',
        ];
        $this->assertEqualsCanonicalizing($expected, array_keys($data));
        $this->assertSame('published', $data['status']);
    }

    public function test_related_services_never_point_at_unpublished_or_unknown_records(): void
    {
        $this->service(['slug' => 'live']);
        $this->service(['slug' => 'hidden', 'status' => 'draft']);
        $this->service(['slug' => 'main', 'related_services' => ['live', 'hidden', 'ghost', 'main']]);

        $this->assertSame(
            ['live'],
            $this->getJson(self::API.'/services/main')->json('data.relatedServices'),
        );
    }

    public function test_service_faqs_are_published_only_and_ordered(): void
    {
        $service = $this->service(['slug' => 'web']);
        foreach ([['Second?', 'published', 2], ['First?', 'published', 1], ['Hidden?', 'draft', 0]] as [$q, $status, $order]) {
            Faq::factory()->create([
                'question' => $q, 'status' => $status, 'order' => $order,
                'faqable_type' => $service->getMorphClass(), 'faqable_id' => $service->id,
            ]);
        }

        $questions = array_column($this->getJson(self::API.'/services/web')->json('data.faqs'), 'question');

        $this->assertSame(['First?', 'Second?'], $questions);
    }

    public function test_technology_labels_come_from_the_relationship_and_inactive_ones_are_hidden(): void
    {
        $service = $this->service(['slug' => 'web']);
        $on = Technology::factory()->create(['slug' => 'laravel', 'name' => 'Laravel', 'is_active' => true]);
        $off = Technology::factory()->create(['slug' => 'retired', 'name' => 'Retired', 'is_active' => false]);
        $service->technologies()->attach([$on->id => ['label' => 'Laravel 13'], $off->id => ['label' => null]]);

        $this->assertSame(
            [['id' => 'laravel', 'label' => 'Laravel 13']],
            $this->getJson(self::API.'/services/web')->json('data.technologies'),
        );
    }

    /* ------------------------------ projects ------------------------------ */

    public function test_a_project_must_be_public_dated_in_the_past_and_have_recorded_permission(): void
    {
        $this->publicProject(['slug' => 'visible']);
        Project::factory()->unpublished()->create(['slug' => 'private', 'permission_recorded_at' => now()]);
        Project::factory()->scheduled()->create(['slug' => 'future', 'permission_recorded_at' => now()]);
        Project::factory()->published()->create(['slug' => 'no-permission', 'permission_recorded_at' => null]);

        $slugs = array_column($this->getJson(self::API.'/projects')->assertOk()->json('data'), 'slug');
        $this->assertSame(['visible'], $slugs);

        foreach (['private', 'future', 'no-permission'] as $hidden) {
            $this->getJson(self::API.'/projects/'.$hidden)->assertNotFound();
        }
        $this->getJson(self::API.'/projects/visible')->assertOk();
    }

    public function test_private_project_fields_never_appear_anywhere_in_the_response(): void
    {
        $this->publicProject([
            'slug' => 'safe',
            'budget' => 987654,
            'internal_notes' => 'INTERNAL-NOTE-MARKER',
            'permission_note' => 'PERMISSION-NOTE-MARKER',
            'role' => 'ROLE-MARKER',
        ]);

        foreach (['/projects', '/projects/safe', '/sitemap'] as $path) {
            $body = $this->getJson(self::API.$path)->assertOk()->getContent();

            foreach (['987654', 'INTERNAL-NOTE-MARKER', 'PERMISSION-NOTE-MARKER', 'ROLE-MARKER', 'client_id', 'budget', 'internal_notes', 'start_date'] as $leak) {
                $this->assertStringNotContainsString($leak, $body, "{$leak} leaked from {$path}");
            }
        }
    }

    public function test_a_project_has_exactly_the_documented_fields(): void
    {
        $this->publicProject(['slug' => 'safe', 'external_url' => 'https://example.com/live']);

        $data = $this->getJson(self::API.'/projects/safe')->assertOk()->json('data');

        $expected = [
            'slug', 'name', 'category', 'summary', 'cover', 'services', 'order', 'status', 'context',
            'work', 'solution', 'technologies', 'screenshots', 'outcomes', 'seo', 'externalUrl',
        ];
        $this->assertEqualsCanonicalizing($expected, array_keys($data));
        $this->assertSame(['url', 'width', 'height', 'alt'], array_keys($data['cover']));
    }

    public function test_a_project_lists_only_published_services(): void
    {
        $live = $this->service(['slug' => 'live']);
        $draft = $this->service(['slug' => 'draft-one', 'status' => 'draft']);
        $project = $this->publicProject(['slug' => 'p']);
        $project->services()->attach([$live->id, $draft->id]);

        $this->assertSame(['live'], $this->getJson(self::API.'/projects/p')->json('data.services'));
    }

    public function test_an_insecure_or_invalid_external_url_is_not_published(): void
    {
        $this->publicProject(['slug' => 'http', 'external_url' => 'http://example.com']);
        $this->publicProject(['slug' => 'junk', 'external_url' => 'javascript:alert(1)']);

        foreach (['http', 'junk'] as $slug) {
            $this->assertArrayNotHasKey('externalUrl', $this->getJson(self::API.'/projects/'.$slug)->json('data'));
        }
    }

    public function test_images_without_alt_text_or_dimensions_are_omitted_not_guessed(): void
    {
        $project = $this->publicProject(['slug' => 'img', 'cover_alt' => null]);
        ProjectMedia::factory()->create(['project_id' => $project->id, 'path' => '/work/a.webp', 'alt_text' => 'Described', 'width' => 100, 'height' => 50]);
        ProjectMedia::factory()->create(['project_id' => $project->id, 'path' => '/work/b.webp', 'alt_text' => null, 'width' => 100, 'height' => 50]);
        ProjectMedia::factory()->create(['project_id' => $project->id, 'path' => '/work/c.webp', 'alt_text' => 'No size', 'width' => null, 'height' => null]);

        $data = $this->getJson(self::API.'/projects/img')->json('data');

        $this->assertNull($data['cover']);
        $this->assertCount(1, $data['screenshots']);
        $this->assertSame('/work/a.webp', $data['screenshots'][0]['media']['url']);
    }

    public function test_storage_images_become_absolute_and_frontend_assets_stay_relative(): void
    {
        config(['app.url' => 'https://cms.example.test']);
        $project = $this->publicProject(['slug' => 'urls', 'featured_image' => '/storage/media/cover.webp']);
        ProjectMedia::factory()->create(['project_id' => $project->id, 'path' => '/work/shot.webp', 'alt_text' => 'Shot', 'width' => 10, 'height' => 10]);

        $data = $this->getJson(self::API.'/projects/urls')->json('data');

        $this->assertSame('https://cms.example.test/storage/media/cover.webp', $data['cover']['url']);
        $this->assertSame('/work/shot.webp', $data['screenshots'][0]['media']['url']);
    }

    public function test_projects_can_be_filtered_by_service_and_featured(): void
    {
        $web = $this->service(['slug' => 'web']);
        $a = $this->publicProject(['slug' => 'a', 'is_featured' => true]);
        $b = $this->publicProject(['slug' => 'b']);
        $a->services()->attach($web->id);

        $this->assertSame(['a'], array_column($this->getJson(self::API.'/projects?service=web')->json('data'), 'slug'));
        $this->assertSame(['a'], array_column($this->getJson(self::API.'/projects?featured=1')->json('data'), 'slug'));
        $this->getJson(self::API.'/projects?service=Bad Slug!')->assertStatus(422);
    }

    /* ----------------------- list rules shared by endpoints ----------------------- */

    public function test_lists_are_paginated_with_a_hard_maximum(): void
    {
        foreach (range(1, 3) as $i) {
            $this->service(['slug' => "s-{$i}", 'order' => $i]);
        }

        $this->getJson(self::API.'/services?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta', ['page' => 1, 'per_page' => 2, 'total' => 3])
            ->assertJsonCount(2, 'data');
        $this->getJson(self::API.'/services?per_page=2&page=2')->assertJsonCount(1, 'data');
        $this->getJson(self::API.'/services?per_page=51')->assertStatus(422);
        $this->getJson(self::API.'/services?per_page=0')->assertStatus(422);
        $this->getJson(self::API.'/services?page=abc')->assertStatus(422);
    }

    public function test_responses_are_cacheable_when_ok_and_never_cached_when_not(): void
    {
        $this->service(['slug' => 'web']);

        $ok = $this->getJson(self::API.'/services/web');
        $this->assertStringContainsString('public', (string) $ok->headers->get('Cache-Control'));
        $this->assertStringContainsString('s-maxage=300', (string) $ok->headers->get('Cache-Control'));

        $missing = $this->getJson(self::API.'/services/nope');
        $this->assertStringContainsString('no-store', (string) $missing->headers->get('Cache-Control'));
    }

    public function test_the_api_is_anonymous_stateless_and_read_only(): void
    {
        $this->service(['slug' => 'web']);

        $response = $this->getJson(self::API.'/services/web');
        $this->assertEmpty($response->headers->getCookies(), 'the public API must not set cookies');

        $this->postJson(self::API.'/services', [])->assertStatus(405);
        $this->putJson(self::API.'/services/web', [])->assertStatus(405);
        $this->deleteJson(self::API.'/services/web')->assertStatus(405);
    }

    /* ----------------------------- other endpoints ----------------------------- */

    public function test_technologies_list_only_active_entries_with_local_logos(): void
    {
        Technology::factory()->create(['slug' => 'laravel', 'name' => 'Laravel', 'logo_path' => '/tech/color/laravel.svg', 'is_active' => true, 'order' => 1]);
        Technology::factory()->create(['slug' => 'remote', 'name' => 'Remote', 'logo_path' => 'https://evil.example/x.svg', 'is_active' => true, 'order' => 2]);
        Technology::factory()->create(['slug' => 'off', 'name' => 'Off', 'is_active' => false]);

        $data = $this->getJson(self::API.'/technologies')->assertOk()->json('data');

        $this->assertSame(['laravel', 'remote'], array_column($data, 'id'));
        $this->assertSame('/tech/color/laravel.svg', $data[0]['logo']);
        $this->assertArrayNotHasKey('logo', $data[1], 'only root-relative logos are served');
    }

    public function test_global_faqs_exclude_service_faqs_and_drafts(): void
    {
        $service = $this->service(['slug' => 'web']);
        Faq::factory()->create(['question' => 'Global?', 'status' => 'published', 'faqable_type' => null, 'faqable_id' => null]);
        Faq::factory()->create(['question' => 'Draft?', 'status' => 'draft', 'faqable_type' => null, 'faqable_id' => null]);
        Faq::factory()->create(['question' => 'Scoped?', 'status' => 'published', 'faqable_type' => $service->getMorphClass(), 'faqable_id' => $service->id]);

        $this->assertSame(['Global?'], array_column($this->getJson(self::API.'/faqs')->json('data'), 'question'));
        $this->assertSame(['Scoped?'], array_column($this->getJson(self::API.'/faqs?service=web')->json('data'), 'question'));
        $this->assertSame([], $this->getJson(self::API.'/faqs?service=ghost')->json('data'));
    }

    public function test_only_published_testimonials_are_returned_and_without_a_rating(): void
    {
        Testimonial::factory()->create(['author' => 'Real Author', 'quote' => 'Shown', 'status' => 'published', 'rating' => 5]);
        Testimonial::factory()->create(['author' => 'Draft Author', 'quote' => 'Hidden', 'status' => 'draft']);

        $body = $this->getJson(self::API.'/testimonials')->assertOk();

        $this->assertSame(['Real Author'], array_column($body->json('data'), 'author'));
        $this->assertStringNotContainsString('rating', $body->getContent());
        $this->assertStringNotContainsString('Draft Author', $body->getContent());
    }

    public function test_navigation_lists_active_links_only_grouped(): void
    {
        NavigationItem::query()->delete();
        NavigationItem::factory()->create(['label' => 'Services', 'href' => '/services', 'group' => 'primary', 'is_active' => true, 'order' => 1]);
        NavigationItem::factory()->create(['label' => 'About', 'href' => '/about', 'group' => 'primary', 'is_active' => false, 'order' => 2]);
        NavigationItem::factory()->create(['label' => 'Contact', 'href' => '/contact', 'group' => 'footer', 'is_active' => true, 'order' => 1]);

        $data = $this->getJson(self::API.'/navigation')->assertOk()->json('data');

        $this->assertSame(['primary', 'footer'], array_keys($data));
        $this->assertSame(['Services'], array_column($data['primary'], 'label'));
        $this->assertStringNotContainsString('/about', json_encode($data));
    }

    public function test_site_exposes_only_public_brand_facts(): void
    {
        SiteSetting::current()->update([
            'brand_name' => 'NexxBuild',
            'contact_email' => 'enquiries@nexxbuild.org',
            'sales_email' => 'sales@nexxbuild.org',
            'contact_phone' => '+233 59 193 2184',
            'secondary_phone' => '+233 53 562 5178',
            'ga4_measurement_id' => 'G-PRIVATE123',
            'docs_url' => 'https://internal.example/docs',
            'coming_soon_message' => 'COMING-SOON-MARKER',
        ]);
        SocialLink::factory()->create(['label' => 'Shown', 'url' => 'https://example.com/shown', 'is_active' => true]);
        SocialLink::factory()->create(['label' => 'Off', 'url' => 'https://example.com/off', 'is_active' => false]);

        $response = $this->getJson(self::API.'/site')->assertOk();
        $data = $response->json('data');

        $this->assertSame('+233591932184', $data['contact']['phones'][0]['tel']);
        $this->assertSame(['Shown'], array_column($data['social'], 'label'));
        foreach (['G-PRIVATE123', 'internal.example', 'COMING-SOON-MARKER', 'license', 'ga4'] as $leak) {
            $this->assertStringNotContainsString($leak, $response->getContent());
        }
    }

    public function test_the_sitemap_lists_only_published_indexable_records(): void
    {
        $this->service(['slug' => 'live'])->seo()->create(['robots' => 'index,follow']);
        $this->service(['slug' => 'noindexed'])->seo()->create(['robots' => 'noindex,follow']);
        $this->service(['slug' => 'draft', 'status' => 'draft']);
        $this->publicProject(['slug' => 'shown']);
        Project::factory()->unpublished()->create(['slug' => 'private']);

        $paths = array_column($this->getJson(self::API.'/sitemap')->assertOk()->json('data'), 'path');

        $this->assertEqualsCanonicalizing(['/services/live', '/work/shown'], $paths);
    }
}
