<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFaqRequest;
use App\Http\Requests\Admin\UpdateFaqRequest;
use App\Models\Faq;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FaqController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Faq::class);

        return Inertia::render('Portal/Admin/Faqs/Index', [
            'faqs' => Faq::query()->with('faqable')->ordered()->get(),
            'services' => Service::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreFaqRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('service_id');

        if ($serviceId = $request->input('service_id')) {
            $data['faqable_type'] = Service::class;
            $data['faqable_id'] = $serviceId;
        }

        Faq::create($data);

        return back()->with('success', 'FAQ added.');
    }

    public function update(UpdateFaqRequest $request, Faq $faq): RedirectResponse
    {
        $data = $request->safe()->except('service_id');

        $serviceId = $request->input('service_id');
        $data['faqable_type'] = $serviceId ? Service::class : null;
        $data['faqable_id'] = $serviceId;

        $faq->update($data);

        return back()->with('success', 'FAQ updated.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $this->authorize('delete', $faq);

        $faq->delete();

        return back()->with('success', 'FAQ deleted.');
    }
}
