<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePricingFeatureRequest;
use App\Http\Requests\Admin\StorePricingPlanRequest;
use App\Models\Faq;
use App\Models\PricingCategory;
use App\Models\PricingFeature;
use App\Models\PricingPlan;
use App\Models\PricingSetting;
use App\Models\Project;
use App\Models\Service;
use Inertia\Inertia;
use Inertia\Response;

class PricingWorkspaceController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', PricingPlan::class);

        return Inertia::render('Portal/Admin/Pricing/Index', [
            'categories' => PricingCategory::query()->ordered()->get(),
            'plans' => PricingPlan::query()
                ->with(['category', 'project', 'prices', 'services:id,name', 'features'])
                ->ordered()
                ->get(),
            'features' => PricingFeature::query()->ordered()->get(),
            'featureIcons' => StorePricingFeatureRequest::ICONS,
            'currencies' => StorePricingPlanRequest::CURRENCIES,
            'services' => Service::query()->orderBy('name')->get(['id', 'name']),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'settings' => PricingSetting::current()->load('seo'),
            'faqs' => Faq::query()->whereNull('faqable_id')->orderBy('question')->get(['id', 'question']),
        ]);
    }
}
