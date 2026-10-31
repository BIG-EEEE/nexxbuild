<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Project;
use App\Models\PublishEvent;
use App\Models\Service;
use App\Models\Technology;
use App\Models\Testimonial;
use App\Support\Api\PublicContent;
use App\Support\Publishing\FrontendRevalidator;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * NexxBuild's dashboard (headless mode): what is on the website, what is held back and why, and
 * whether the website is being told about changes. Every figure is a count of real records; there
 * are no business statistics, enquiry numbers or trends, because none exist yet.
 */
class ContentDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $live = PublicContent::projects()->pluck('id')->all();

        $heldBack = Project::query()
            ->whereNotIn('id', $live)
            ->orderBy('order')
            ->get(['id', 'slug', 'name', 'is_public', 'published_at', 'permission_recorded_at'])
            ->map(fn (Project $p) => [
                'slug' => $p->slug,
                'name' => $p->name,
                'reasons' => $this->heldBackReasons($p),
            ])
            ->values()
            ->all();

        $recent = collect()
            ->merge(Service::query()->latest('updated_at')->limit(8)->get(['slug', 'name', 'status', 'updated_at'])
                ->map(fn (Service $s) => [
                    'type' => 'Service', 'name' => $s->name, 'state' => $s->status,
                    'href' => "/portal/admin/website/services/{$s->slug}/edit", 'at' => $s->updated_at?->toIso8601String(),
                ]))
            ->merge(Project::query()->latest('updated_at')->limit(8)->get(['id', 'slug', 'name', 'updated_at'])
                ->map(fn (Project $p) => [
                    'type' => 'Project', 'name' => $p->name, 'state' => in_array($p->id, $live, true) ? 'published' : 'held back',
                    'href' => "/portal/admin/website/projects/{$p->slug}/edit", 'at' => $p->updated_at?->toIso8601String(),
                ]))
            ->sortByDesc('at')
            ->take(8)
            ->values()
            ->all();

        $events = PublishEvent::query()->latest('id')->limit(5)->get(['status', 'tags', 'subject_type', 'subject_slug', 'http_status', 'error', 'created_at']);

        return Inertia::render('Portal/ContentDashboard', [
            'stats' => [
                'services' => [
                    'published' => Service::query()->where('status', 'published')->count(),
                    'draft' => Service::query()->where('status', 'draft')->count(),
                    'archived' => Service::query()->where('status', 'archived')->count(),
                ],
                'projects' => ['live' => count($live), 'heldBack' => count($heldBack)],
                'technologies' => [
                    'active' => Technology::query()->where('is_active', true)->count(),
                    'hidden' => Technology::query()->where('is_active', false)->count(),
                ],
                'faqs' => [
                    'published' => Faq::query()->where('status', 'published')->count(),
                    'draft' => Faq::query()->where('status', 'draft')->count(),
                ],
                'testimonials' => [
                    'published' => Testimonial::query()->where('status', 'published')->count(),
                    'draft' => Testimonial::query()->where('status', 'draft')->count(),
                ],
            ],
            'heldBack' => $heldBack,
            'recent' => $recent,
            'publishing' => [
                'configured' => FrontendRevalidator::configured(),
                'events' => $events->map(fn (PublishEvent $e) => [
                    'status' => $e->status,
                    'tags' => $e->tags,
                    'subject' => trim(($e->subject_type ?? '').' '.($e->subject_slug ?? '')),
                    'httpStatus' => $e->http_status,
                    'error' => $e->error,
                    'at' => $e->created_at?->toIso8601String(),
                ])->all(),
            ],
            // Sign-in codes are emailed: with the log or array mailer nobody can receive one.
            'signInEmailReady' => ! in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    /** @return list<string> Why a project is not on the public website, in plain words. */
    private function heldBackReasons(Project $p): array
    {
        $reasons = [];
        if (! $p->permission_recorded_at) {
            $reasons[] = 'Publication permission is not recorded';
        }
        if (! $p->is_public) {
            $reasons[] = 'Not set to public';
        } elseif (! $p->published_at) {
            $reasons[] = 'No publish date';
        } elseif ($p->published_at->greaterThan(Carbon::now())) {
            $reasons[] = 'Publish date is in the future';
        }

        return $reasons;
    }
}
