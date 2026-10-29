<?php

namespace Tests\Feature\Public;

use App\Models\Incident;
use App\Models\SiteSetting;
use App\Models\StatusObservation;
use App\Models\StatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_status_page_loads_without_authentication(): void
    {
        $this->get('/status')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Public/Status'));
    }

    public function test_the_status_page_returns_404_when_disabled(): void
    {
        SiteSetting::current()->update(['status_page_enabled' => false]);

        $this->get('/status')->assertNotFound();
    }

    public function test_overall_health_is_operational_when_every_service_is_healthy(): void
    {
        $service = StatusService::factory()->create(['is_public' => true]);
        StatusObservation::factory()->create([
            'status_service_id' => $service->id,
            'status' => 'operational',
            'checked_at' => now(),
        ]);

        $this->get('/status')->assertInertia(
            fn ($page) => $page->where('overall.status', 'operational')
        );
    }

    public function test_overall_health_reflects_an_outage(): void
    {
        $service = StatusService::factory()->create(['is_public' => true]);
        StatusObservation::factory()->create([
            'status_service_id' => $service->id,
            'status' => 'outage',
            'checked_at' => now(),
        ]);

        $this->get('/status')->assertInertia(
            fn ($page) => $page->where('overall.status', 'outage')
        );
    }

    public function test_a_private_service_never_appears_on_the_public_page(): void
    {
        StatusService::factory()->create(['name' => 'Internal Only', 'is_public' => false]);

        $this->get('/status')->assertInertia(fn ($page) => $page->where(
            'services',
            fn ($services) => collect($services)->doesntContain(fn ($s) => $s['name'] === 'Internal Only')
        ));
    }

    public function test_uptime_honestly_reports_that_monitoring_has_not_started_for_the_full_window(): void
    {
        $service = StatusService::factory()->create([
            'is_public' => true,
            'monitoring_started_on' => now()->subDay(),
        ]);
        StatusObservation::factory()->create([
            'status_service_id' => $service->id,
            'status' => 'operational',
            'checked_at' => now(),
        ]);

        $this->get('/status')->assertInertia(fn ($page) => $page->where(
            'services.0.uptime.90d.monitoring_started',
            true
        ));
    }

    public function test_no_incidents_shows_an_honest_empty_state_not_a_fabricated_one(): void
    {
        $this->get('/status')->assertInertia(
            fn ($page) => $page->where('recentIncidents', [])->where('activeIncidents', [])
        );
    }

    public function test_a_public_active_incident_appears_on_the_status_page(): void
    {
        $incident = Incident::factory()->create([
            'status' => 'investigating',
            'is_public' => true,
            'started_at' => now(),
        ]);

        $this->get('/status')->assertInertia(fn ($page) => $page->where(
            'activeIncidents',
            fn ($incidents) => collect($incidents)->contains(fn ($i) => $i['id'] === $incident->id)
        ));
    }

    public function test_a_private_incident_never_appears_on_the_public_page(): void
    {
        Incident::factory()->create(['is_public' => false, 'started_at' => now()]);

        $this->get('/status')->assertInertia(
            fn ($page) => $page->where('activeIncidents', [])->where('recentIncidents', [])
        );
    }

    public function test_the_configured_documentation_url_appears_on_the_page(): void
    {
        SiteSetting::current()->update(['docs_url' => 'https://docs.example.com']);

        $this->get('/status')->assertInertia(
            fn ($page) => $page->where('docsUrl', 'https://docs.example.com')
        );
    }

    public function test_no_payment_secrets_or_credentials_ever_reach_the_status_response(): void
    {
        $response = $this->get('/status');
        $content = $response->getContent();

        $this->assertStringNotContainsString('secret_key', $content);
        $this->assertStringNotContainsString('webhook_secret', $content);
        $this->assertStringNotContainsString(config('database.connections.'.config('database.default').'.password') ?: 'unused-marker', $content);
    }
}
