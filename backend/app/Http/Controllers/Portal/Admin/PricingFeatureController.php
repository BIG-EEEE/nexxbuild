<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePricingFeatureRequest;
use App\Http\Requests\Admin\UpdatePricingFeatureRequest;
use App\Models\PricingFeature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PricingFeatureController extends Controller
{
    public function store(StorePricingFeatureRequest $request): RedirectResponse
    {
        PricingFeature::create($request->validated());

        return back()->with('success', 'Feature added.');
    }

    public function update(UpdatePricingFeatureRequest $request, PricingFeature $pricing_feature): RedirectResponse
    {
        $pricing_feature->update($request->validated());

        return back()->with('success', 'Feature updated.');
    }

    public function destroy(PricingFeature $pricing_feature): RedirectResponse
    {
        $this->authorize('delete', $pricing_feature);

        $pricing_feature->delete();

        return back()->with('success', 'Feature removed.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', PricingFeature::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:pricing_features,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            PricingFeature::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }
}
