<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTestimonialRequest;
use App\Http\Requests\Admin\UpdateTestimonialRequest;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TestimonialController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Testimonial::class);

        return Inertia::render('Portal/Admin/Testimonials/Index', [
            'testimonials' => Testimonial::query()->with('testimonialSubject')->latest()->get(),
            'services' => Service::query()->orderBy('name')->get(['id', 'name']),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreTestimonialRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['service_id', 'project_id']);
        $data = array_merge($data, $this->subjectFrom($request));

        Testimonial::create($data);

        return back()->with('success', 'Testimonial added.');
    }

    public function update(UpdateTestimonialRequest $request, Testimonial $testimonial): RedirectResponse
    {
        $data = $request->safe()->except(['service_id', 'project_id']);
        $data = array_merge($data, $this->subjectFrom($request));

        $testimonial->update($data);

        return back()->with('success', 'Testimonial updated.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $this->authorize('delete', $testimonial);

        $testimonial->delete();

        return back()->with('success', 'Testimonial deleted.');
    }

    /**
     * A testimonial attaches to at most one subject — a project takes
     * precedence if both were somehow submitted, since the admin UI only
     * ever offers one dropdown at a time per subject type.
     *
     * @return array{testimonial_subject_type: class-string|null, testimonial_subject_id: int|null}
     */
    private function subjectFrom(StoreTestimonialRequest|UpdateTestimonialRequest $request): array
    {
        if ($projectId = $request->input('project_id')) {
            return ['testimonial_subject_type' => Project::class, 'testimonial_subject_id' => $projectId];
        }

        if ($serviceId = $request->input('service_id')) {
            return ['testimonial_subject_type' => Service::class, 'testimonial_subject_id' => $serviceId];
        }

        return ['testimonial_subject_type' => null, 'testimonial_subject_id' => null];
    }
}
