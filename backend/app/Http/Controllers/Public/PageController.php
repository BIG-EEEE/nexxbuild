<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Form;
use App\Models\HomepageSetting;
use App\Models\MarqueeImage;
use App\Models\Post;
use App\Models\PricingCategory;
use App\Models\PricingPlan;
use App\Models\PricingSetting;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\RecaptchaSetting;
use App\Models\Service;
use App\Models\Technology;
use App\Models\Testimonial;
use App\Models\TrustItem;
use App\Support\Forms\FormHydrator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PageController extends Controller
{
    public function home(): Response
    {
        $homepage = HomepageSetting::current();

        // A plain whereIn() would silently drop unpublished picks and
        // ignore the chosen ordering — sortBy() by position in $ids
        // restores both. Inlined per model rather than a shared generic
        // helper: Larastan can't carry a template parameter through
        // sortBy()'s closure (the same closure-generic gap documented
        // elsewhere in this codebase for whereHas()/relation closures).
        if ($homepage->work_project_ids) {
            $projectIds = $homepage->work_project_ids;
            $projects = Project::public()->with(['categories', 'technologies'])
                ->whereIn('id', $projectIds)->get()
                ->sortBy(fn (Project $project) => array_search($project->id, $projectIds, true))
                ->values();
        } else {
            $projects = Project::public()->ordered()->with(['categories', 'technologies'])->limit($homepage->work_count)->get();
        }

        if ($homepage->testimonial_ids) {
            $testimonialIds = $homepage->testimonial_ids;
            $testimonials = Testimonial::published()->whereIn('id', $testimonialIds)->get()
                ->sortBy(fn (Testimonial $testimonial) => array_search($testimonial->id, $testimonialIds, true))
                ->values();
        } else {
            $testimonials = Testimonial::published()->featured()->latest()->limit(6)->get();
        }

        if ($homepage->faq_ids) {
            $faqIds = $homepage->faq_ids;
            $faqs = Faq::published()->global()->whereIn('id', $faqIds)->get()
                ->sortBy(fn (Faq $faq) => array_search($faq->id, $faqIds, true))
                ->values();
        } else {
            $faqs = Faq::published()->global()->ordered()->limit(6)->get();
        }

        return Inertia::render('Public/Home', [
            'homepageSettings' => $homepage,
            'trustItems' => TrustItem::query()->active()->ordered()->get(),
            'services' => Service::published()->ordered()->get(),
            'technologies' => Technology::query()->orderBy('name')->get(),
            'faqs' => $faqs,
            'testimonials' => $testimonials,
            'projects' => $projects,
            'marqueeImages' => MarqueeImage::query()->active()->ordered()->get(['id', 'path', 'alt_text']),
            'recentPosts' => Post::published()
                ->with('category:id,name,slug')
                ->latest('published_at')
                ->limit(3)
                ->get(['id', 'slug', 'title', 'excerpt', 'featured_image', 'featured_image_alt', 'post_category_id', 'published_at', 'reading_time']),
        ]);
    }

    public function about(): Response
    {
        return Inertia::render('Public/About', [
            'services' => Service::published()->ordered()->get(['id', 'slug', 'name']),
            'projects' => Project::public()->ordered()->get(['id', 'slug', 'name']),
        ]);
    }

    public function services(): Response
    {
        return Inertia::render('Public/Services', [
            'services' => Service::published()
                ->ordered()
                ->with('technologies')
                ->withCount(['projects' => fn ($query) => $query
                    ->where('is_public', true)
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now())])
                ->get(),
        ]);
    }

    public function serviceShow(Request $request, string $slug): Response
    {
        $service = Service::query()
            ->where('slug', $slug)
            ->with(['technologies', 'faqs' => fn ($query) => $query->published()->ordered(), 'seo'])
            ->firstOrFail();

        // Draft/archived services aren't publicly reachable even by direct
        // link — only `published` is visitor-facing.
        abort_unless($service->status === 'published', HttpResponse::HTTP_NOT_FOUND);

        return Inertia::render('Public/ServiceShow', [
            'service' => $service,
            'seo' => $service->seoPayload("/services/{$service->slug}"),
            'relatedServices' => Service::published()
                ->where('id', '!=', $service->id)
                ->ordered()
                ->limit(3)
                ->get(),
            // Real project↔service connections (M5 §12) — a visitor on a
            // service page should be able to see actual work in it, not
            // just read a description of the capability.
            'relatedProjects' => $service->projects()
                ->where('is_public', true)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->orderBy('order')
                ->orderByDesc('published_at')
                ->limit(4)
                ->get(),
            // Real service↔plan connections (M7 §11) — never hardcoded in
            // React; a service with no linked plans is presented honestly
            // as custom-quoted, not padded with a fake "starting from".
            'relatedPlans' => $service->pricingPlans()
                ->where('is_active', true)
                ->with('prices')
                ->get(),
        ]);
    }

    public function work(Request $request): Response
    {
        $projects = Project::public()
            ->ordered()
            ->with(['categories', 'technologies', 'services'])
            // Cards show a film badge when the case study has a video.
            ->withExists(['media as has_film' => fn ($query) => $query->where('type', 'video')])
            ->get();

        return Inertia::render('Public/Work', [
            'projects' => $projects,
            'categories' => ProjectCategory::query()
                ->whereHas('projects', fn ($query) => $query
                    ->where('is_public', true)
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now()))
                ->orderBy('name')
                ->get(),
            'services' => Service::published()
                ->whereHas('projects', fn ($query) => $query
                    ->where('is_public', true)
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now()))
                ->ordered()
                ->get(['id', 'slug', 'name']),
        ]);
    }

    public function workShow(Request $request, string $slug): Response
    {
        $project = Project::query()
            ->where('slug', $slug)
            ->with([
                'client', 'categories', 'technologies', 'services', 'media', 'seo',
                'sections' => fn ($query) => $query->orderBy('order'),
                'testimonials' => fn ($query) => $query->published(),
            ])
            ->firstOrFail();

        // Server-side gate (M4 §29) — a project not currently public/
        // published is never reachable, even by direct link.
        $isPublished = $project->published_at !== null
            && Carbon::parse($project->published_at)->isPast();
        abort_unless($project->is_public && $isPublished, HttpResponse::HTTP_NOT_FOUND);

        $ordered = Project::public()->ordered()->get(['id', 'slug', 'name', 'summary', 'featured_image']);
        $index = $ordered->search(fn ($item) => $item->id === $project->id);
        $next = $index !== false ? $ordered->get(($index + 1) % $ordered->count()) : null;
        $previous = $index !== false ? $ordered->get(($index - 1 + $ordered->count()) % $ordered->count()) : null;

        return Inertia::render('Public/WorkShow', [
            'project' => $project,
            'seo' => $project->seoPayload("/work/{$project->slug}"),
            'next' => $next && $next->id !== $project->id ? $next : null,
            'previous' => $previous && $previous->id !== $project->id ? $previous : null,
        ]);
    }

    public function pricing(): Response
    {
        $settings = PricingSetting::current();

        $faqs = $settings->faq_ids
            ? Faq::published()->global()->whereIn('id', $settings->faq_ids)->get()
                ->sortBy(fn (Faq $faq) => array_search($faq->id, $settings->faq_ids, true))
                ->values()
            : collect();

        return Inertia::render('Public/Pricing', [
            'seo' => $settings->seoPayload('/pricing'),
            'settings' => $settings,
            'categories' => PricingCategory::query()->active()->ordered()->get(),
            'plans' => PricingPlan::query()
                ->active()
                ->with(['category', 'project:id,name,slug,role,external_url', 'prices', 'features'])
                ->ordered()
                ->get(),
            'faqs' => $faqs,
        ]);
    }

    public function contact(Request $request): Response
    {
        // A ?plan= slug carries pricing context into the form (M7 §17) —
        // resolved server-side against real, active plans only, never
        // trusted as arbitrary display text from the query string.
        $selectedPlan = $request->filled('plan')
            ? PricingPlan::query()->active()->where('slug', $request->string('plan'))->first(['id', 'name', 'slug'])
            : null;

        $recaptcha = RecaptchaSetting::current();

        return Inertia::render('Public/Contact', [
            'services' => Service::published()->ordered()->get(['id', 'slug', 'name']),
            'selectedPlan' => $selectedPlan,
            'recaptcha' => [
                'enabled' => $recaptcha->enabled && $recaptcha->isConfigured(),
                'siteKey' => $recaptcha->site_key,
                'mode' => $recaptcha->mode,
            ],
        ]);
    }

    /**
     * The project-requirements/discovery form's dedicated page (its own
     * route rather than the generic Page/Block system, same convention
     * as /contact) — a signed-in client lands here from their dashboard
     * just as easily as a guest lands here from a marketing link; either
     * way `FormSubmissionController::store` associates it with their
     * account automatically when they're authenticated.
     */
    public function startProject(): Response
    {
        $form = Form::query()->active()->where('slug', 'start-a-project')->first();

        return Inertia::render('Public/StartProject', [
            'form' => $form ? FormHydrator::hydrate($form) : null,
        ]);
    }
}
