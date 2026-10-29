<?php

namespace Tests\Feature\Api;

use App\Models\Project;
use App\Models\PublishEvent;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\Technology;
use App\Support\Import\NexxBuildContentImporter;
use App\Support\Publishing\FrontendRevalidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class PublishingTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'a-long-test-secret-0123456789';

    protected function setUp(): void
    {
        parent::setUp();
        FrontendRevalidator::reset();
    }

    private function configureHook(): void
    {
        config([
            'frontend.revalidate_url' => 'https://site.example.test/api/revalidate',
            'frontend.revalidate_secret' => self::SECRET,
        ]);
    }

    /* ----------------------------- revalidation ----------------------------- */

    public function test_nothing_is_sent_and_nothing_breaks_when_the_hook_is_not_configured(): void
    {
        Http::fake();

        Service::factory()->create(['slug' => 'web']);
        $this->assertNull(FrontendRevalidator::flush());

        Http::assertNothingSent();
        $this->assertSame(0, PublishEvent::query()->count());
    }

    public function test_saving_a_service_sends_one_signed_request_with_only_allowed_tags(): void
    {
        $this->configureHook();
        Http::fake(['site.example.test/*' => Http::response(['revalidated' => ['services']], 200)]);

        $service = Service::factory()->create(['slug' => 'web']);
        $service->update(['name' => 'Renamed']);
        $event = FrontendRevalidator::flush();

        Http::assertSentCount(1);
        Http::assertSent(function (HttpRequest $request) {
            $raw = $request->body();
            $body = json_decode($raw, true);
            $signature = $request->header('x-nexxbuild-signature')[0] ?? '';

            return $request->url() === 'https://site.example.test/api/revalidate'
                && hash_equals(hash_hmac('sha256', $raw, self::SECRET), $signature)
                && $body['tags'] === ['services', 'sitemap']
                && abs($body['timestamp'] - time()) < 10;
        });
        $this->assertSame('sent', $event->status);
        $this->assertSame(200, $event->http_status);
    }

    public function test_the_secret_is_never_stored_or_sent_in_the_clear(): void
    {
        $this->configureHook();
        Http::fake(['site.example.test/*' => Http::response([], 200)]);

        Service::factory()->create();
        FrontendRevalidator::flush();

        $stored = json_encode(PublishEvent::query()->get()->toArray());
        $this->assertStringNotContainsString(self::SECRET, $stored);
        Http::assertSent(fn (HttpRequest $r) => ! str_contains($r->body(), self::SECRET)
            && ! str_contains(json_encode($r->headers()), self::SECRET));
    }

    public function test_a_failed_revalidation_never_loses_the_saved_content_and_is_recorded(): void
    {
        $this->configureHook();
        Http::fake(['site.example.test/*' => Http::response('boom', 500)]);

        $service = Service::factory()->create(['slug' => 'web', 'name' => 'Saved name']);
        $event = FrontendRevalidator::flush();

        $this->assertSame('Saved name', Service::query()->where('slug', 'web')->value('name'));
        $this->assertSame('failed', $event->status);
        $this->assertSame(500, $event->http_status);
        $this->assertNotEmpty($event->error);
    }

    public function test_an_unreachable_frontend_is_recorded_without_leaking_the_url_and_does_not_throw(): void
    {
        $this->configureHook();
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('cURL error for https://site.example.test/api/revalidate'));

        Service::factory()->create();
        $event = FrontendRevalidator::flush();

        $this->assertSame('failed', $event->status);
        $this->assertStringNotContainsString('site.example.test', (string) $event->error);
    }

    public function test_projects_and_technologies_ask_for_the_right_tags(): void
    {
        $this->configureHook();
        Http::fake(['site.example.test/*' => Http::response([], 200)]);

        Project::factory()->create();
        $e1 = FrontendRevalidator::flush();
        Technology::factory()->create();
        $e2 = FrontendRevalidator::flush();

        $this->assertSame(['projects', 'sitemap'], $e1->tags);
        $this->assertEqualsCanonicalizing(['services', 'projects', 'sitemap'], $e2->tags);
    }

    /* -------------------------------- redirects -------------------------------- */

    public function test_redirects_accept_only_plain_internal_paths(): void
    {
        foreach (['https://evil.example/x', '//evil.example/x', '/\\evil.example', 'javascript:alert(1)', '/a b', "/a\nb", '/x/../y', 'relative', ''] as $bad) {
            try {
                Redirect::query()->create(['from_path' => '/old', 'to_path' => $bad]);
                $this->fail("Accepted unsafe target: {$bad}");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
        $this->assertSame(0, Redirect::query()->count());
    }

    public function test_redirects_cannot_loop_or_point_at_themselves(): void
    {
        Redirect::query()->create(['from_path' => '/a', 'to_path' => '/b']);
        Redirect::query()->create(['from_path' => '/b', 'to_path' => '/c']);

        $this->expectException(InvalidArgumentException::class);
        Redirect::query()->create(['from_path' => '/c', 'to_path' => '/a']);
    }

    public function test_a_redirect_to_itself_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Redirect::query()->create(['from_path' => '/same', 'to_path' => '/same/']);
    }

    public function test_the_same_source_path_cannot_be_ruled_twice(): void
    {
        Redirect::query()->create(['from_path' => '/a', 'to_path' => '/b']);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        Redirect::query()->create(['from_path' => '/a', 'to_path' => '/c']);
    }

    public function test_changing_a_service_slug_creates_a_permanent_redirect_and_keeps_chains_short(): void
    {
        $service = Service::factory()->create(['slug' => 'first']);
        $service->update(['slug' => 'second']);
        $service->update(['slug' => 'third']);

        $rules = Redirect::query()->orderBy('from_path')->get(['from_path', 'to_path', 'status_code'])->toArray();

        $this->assertSame([
            ['from_path' => '/services/first', 'to_path' => '/services/third', 'status_code' => 301],
            ['from_path' => '/services/second', 'to_path' => '/services/third', 'status_code' => 301],
        ], $rules);

        $api = $this->getJson('/api/v1/redirects')->assertOk()->json('data');
        $this->assertCount(2, $api);
        $this->assertSame(['from', 'to', 'status'], array_keys($api[0]));
    }

    public function test_changing_a_project_slug_redirects_under_work(): void
    {
        $project = Project::factory()->create(['slug' => 'old-name']);
        $project->update(['slug' => 'new-name']);

        $this->assertDatabaseHas('redirects', ['from_path' => '/work/old-name', 'to_path' => '/work/new-name']);
    }

    public function test_inactive_redirects_are_not_published(): void
    {
        Redirect::query()->create(['from_path' => '/live', 'to_path' => '/x']);
        Redirect::query()->create(['from_path' => '/off', 'to_path' => '/y', 'is_active' => false]);

        $this->assertSame(['/live'], array_column($this->getJson('/api/v1/redirects')->json('data'), 'from'));
    }

    /* ---------------------------------- import ---------------------------------- */

    private function importer(): NexxBuildContentImporter
    {
        return NexxBuildContentImporter::fromFile(database_path('seeders/data/nexxbuild-content.json'));
    }

    public function test_the_import_creates_the_verified_content_and_holds_projects_back(): void
    {
        $report = $this->importer()->import();

        $this->assertSame(6, $report['counts']['services']);
        $this->assertSame(4, $report['counts']['projects']);
        $this->assertSame(4, $report['counts']['projects awaiting approval']);
        $this->assertSame(6, Service::query()->published()->count());

        // Services are public, projects are not until permission is recorded.
        $this->assertCount(6, $this->getJson('/api/v1/services')->json('data'));
        $this->assertSame([], $this->getJson('/api/v1/projects')->json('data'));
        foreach (['afrimall', 'photonnic', 'qavero', 'cadence-storefront'] as $slug) {
            $this->getJson('/api/v1/projects/'.$slug)->assertNotFound();
        }
    }

    public function test_the_import_is_repeatable_without_duplicates(): void
    {
        $this->importer()->import();
        $first = [Service::query()->count(), Project::query()->count(), Technology::query()->count(), \App\Models\Faq::query()->count()];
        $this->importer()->import();

        $this->assertSame($first, [Service::query()->count(), Project::query()->count(), Technology::query()->count(), \App\Models\Faq::query()->count()]);
    }

    public function test_recording_permission_publishes_the_four_approved_projects_and_nothing_else(): void
    {
        $this->importer()->import('Owner instruction in chat, 2026-10-29 (test)');

        $slugs = array_column($this->getJson('/api/v1/projects')->json('data'), 'slug');
        $this->assertSame(['afrimall', 'photonnic', 'qavero', 'cadence-storefront'], $slugs);
        $this->assertStringNotContainsStringIgnoringCase('bizma', $this->getJson('/api/v1/projects')->getContent());
        $this->assertDatabaseHas('projects', ['slug' => 'afrimall', 'permission_note' => 'Owner instruction in chat, 2026-10-29 (test)']);
    }

    public function test_imported_content_matches_the_frontend_contract_shape(): void
    {
        $this->importer()->import('test approval');

        $services = $this->getJson('/api/v1/services')->json('data');
        $projects = $this->getJson('/api/v1/projects')->json('data');

        foreach ($services as $s) {
            $this->assertNotEmpty($s['headline']);
            $this->assertNotEmpty($s['intro']);
            $this->assertNotEmpty($s['deliverables']);
            $this->assertGreaterThanOrEqual(50, mb_strlen($s['seo']['description']));
            $this->assertLessThanOrEqual(170, mb_strlen($s['seo']['description']));
            $this->assertLessThanOrEqual(70, mb_strlen($s['seo']['title']));
        }
        foreach ($projects as $p) {
            $this->assertNotNull($p['cover'], $p['slug'].' cover');
            $this->assertNotEmpty($p['services']);
            $this->assertSame([], $p['outcomes'], 'no outcomes are invented');
        }
    }

    public function test_the_import_does_not_invent_contact_details(): void
    {
        $this->importer()->import();

        $site = $this->getJson('/api/v1/site')->json('data');
        $this->assertSame('enquiries@nexxbuild.org', $site['contact']['email']);
        $this->assertSame('sales@nexxbuild.org', $site['contact']['salesEmail']);
        $this->assertCount(2, $site['contact']['phones']);
        $this->assertArrayNotHasKey('location', $site['contact']);
        $this->assertSame([], $site['social'] ?? []);
    }

    public function test_navigation_never_advertises_a_page_that_is_not_built(): void
    {
        $this->importer()->import();

        $hrefs = array_column($this->getJson('/api/v1/navigation')->json('data.primary'), 'href');
        $this->assertContains('/services', $hrefs);
        $this->assertNotContains('/about', $hrefs);
    }

    /* -------------------------------- migrations -------------------------------- */

    public function test_the_nexxbuild_migrations_roll_back_and_forward_cleanly(): void
    {
        $this->assertTrue(\Schema::hasColumn('services', 'hero_heading'));
        $this->assertTrue(\Schema::hasTable('redirects'));

        Artisan::call('migrate:rollback', ['--step' => 2, '--force' => true]);
        $this->assertFalse(\Schema::hasColumn('services', 'hero_heading'));
        $this->assertFalse(\Schema::hasTable('redirects'));
        $this->assertFalse(\Schema::hasTable('publish_events'));

        Artisan::call('migrate', ['--force' => true]);
        $this->assertTrue(\Schema::hasColumn('projects', 'permission_recorded_at'));
        $this->assertTrue(\Schema::hasTable('publish_events'));
    }
}
