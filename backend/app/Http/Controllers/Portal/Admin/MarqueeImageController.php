<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMarqueeImageRequest;
use App\Http\Requests\Admin\UpdateMarqueeImageRequest;
use App\Models\MarqueeImage;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MarqueeImageController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', MarqueeImage::class);

        return Inertia::render('Portal/Admin/MarqueeImages/Index', [
            'marqueeImages' => MarqueeImage::query()->ordered()->get(),
        ]);
    }

    public function store(StoreMarqueeImageRequest $request): RedirectResponse
    {
        MarqueeImage::create($request->validated());

        return back()->with('success', 'Image added.');
    }

    public function update(UpdateMarqueeImageRequest $request, MarqueeImage $marquee_image): RedirectResponse
    {
        $marquee_image->update($request->validated());

        return back()->with('success', 'Image updated.');
    }

    public function destroy(MarqueeImage $marquee_image): RedirectResponse
    {
        $this->authorize('delete', $marquee_image);

        $marquee_image->delete();

        return back()->with('success', 'Image removed.');
    }
}
