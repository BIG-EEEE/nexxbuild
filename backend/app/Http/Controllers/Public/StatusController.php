<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\SiteSetting;
use App\Models\StatusService;
use App\Services\Status\StatusReportService;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The public /status page (M14). No secrets ever reach this response —
 * every field here is a name, a status enum, a percentage, or a public
 * incident description, nothing that touches credentials or internal
 * check implementation details.
 */
class StatusController extends Controller
{
    public function index(StatusReportService $report): Response|HttpResponse
    {
        $settings = SiteSetting::current();

        abort_unless($settings->status_page_enabled, HttpResponse::HTTP_NOT_FOUND);

        // Recomputing uptime/history from potentially months of
        // observations is real work — cached briefly so a burst of
        // traffic (plausible exactly when something is unhealthy) can't
        // turn this page into its own load problem, without letting the
        // page lie for more than a minute about current state.
        $payload = Cache::remember('status:public-payload', 60, function () use ($report) {
            $services = StatusService::query()
                ->public()
                ->ordered()
                ->with(['observations' => fn ($q) => $q->where('checked_at', '>=', now()->subDays(90))])
                ->get();

            $overall = $report->overallHealth($services);

            $serviceData = $services->map(fn (StatusService $service) => [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
                'description' => $service->description,
                'status' => $report->currentStatus($service),
                'monitoring_started_on' => $service->monitoring_started_on?->toDateString()
                    ?? $service->created_at->toDateString(),
                'uptime' => [
                    '24h' => $report->uptime($service, 1),
                    '7d' => $report->uptime($service, 7),
                    '30d' => $report->uptime($service, 30),
                    '90d' => $report->uptime($service, 90),
                ],
                'history' => $report->history($service),
            ]);

            return [
                'overall' => $overall,
                'services' => $serviceData->values()->all(),
            ];
        });

        $incidents = Incident::query()
            ->public()
            ->with(['updates', 'services:id,name,slug'])
            ->latest('started_at')
            ->limit(20)
            ->get();

        return Inertia::render('Public/Status', [
            'seo' => [
                'title' => 'System Status',
                'description' => "Live status and uptime history for {$settings->brand_name}.",
                'path' => '/status',
                'robots' => 'index,follow',
            ],
            'overall' => $payload['overall'],
            'services' => $payload['services'],
            'activeIncidents' => $incidents->where('status', '!=', 'resolved')->values(),
            'recentIncidents' => $incidents->where('status', 'resolved')->values(),
            'docsUrl' => $settings->docs_url,
            'support' => [
                'title' => $settings->status_support_title,
                'description' => $settings->status_support_description,
                'link' => $settings->status_support_link,
            ],
            'brandName' => $settings->brand_name,
        ]);
    }
}
