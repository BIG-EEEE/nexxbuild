<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSocialLinkRequest;
use App\Http\Requests\Admin\UpdateSocialLinkRequest;
use App\Models\SocialLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SocialLinkController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', SocialLink::class);

        return Inertia::render('Portal/Admin/SocialLinks/Index', [
            'socialLinks' => SocialLink::query()->ordered()->get(),
        ]);
    }

    public function store(StoreSocialLinkRequest $request): RedirectResponse
    {
        SocialLink::create($request->validated());

        return back()->with('success', 'Social link added.');
    }

    public function update(UpdateSocialLinkRequest $request, SocialLink $social_link): RedirectResponse
    {
        $social_link->update($request->validated());

        return back()->with('success', 'Social link updated.');
    }

    public function destroy(SocialLink $social_link): RedirectResponse
    {
        $this->authorize('delete', $social_link);

        $social_link->delete();

        return back()->with('success', 'Social link removed.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', SocialLink::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:social_links,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            SocialLink::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }
}
