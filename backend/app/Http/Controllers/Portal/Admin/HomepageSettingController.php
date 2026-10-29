<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateHomepageSettingRequest;
use App\Models\Faq;
use App\Models\HomepageSetting;
use App\Models\Project;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class HomepageSettingController extends Controller
{
    public function edit(): Response
    {
        $settings = HomepageSetting::current();
        $this->authorize('view', $settings);

        return Inertia::render('Portal/Admin/Homepage/Edit', [
            'settings' => $settings,
            'projects' => Project::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'testimonials' => Testimonial::query()->orderBy('author')->get(['id', 'author', 'company']),
            'faqs' => Faq::query()->whereNull('faqable_id')->orderBy('question')->get(['id', 'question']),
        ]);
    }

    public function update(UpdateHomepageSettingRequest $request): RedirectResponse
    {
        HomepageSetting::current()->update($request->validated());

        return back()->with('success', 'Homepage settings updated.');
    }
}
