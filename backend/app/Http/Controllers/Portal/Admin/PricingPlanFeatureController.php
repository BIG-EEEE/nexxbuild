<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyncPricingPlanFeatureRequest;
use App\Models\PricingFeature;
use App\Models\PricingPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PricingPlanFeatureController extends Controller
{
    public function store(SyncPricingPlanFeatureRequest $request, PricingPlan $pricing_plan): RedirectResponse
    {
        $pricing_plan->features()->syncWithoutDetaching([
            (int) $request->input('pricing_feature_id') => [
                'is_included' => $request->boolean('is_included', true),
                'value_override' => $request->input('value_override'),
                'order' => $request->integer('order', $pricing_plan->features()->count()),
            ],
        ]);

        return back()->with('success', 'Feature attached.');
    }

    public function destroy(PricingPlan $pricing_plan, PricingFeature $pricing_feature): RedirectResponse
    {
        $this->authorize('update', $pricing_plan);

        $pricing_plan->features()->detach($pricing_feature->id);

        return back()->with('success', 'Feature removed from plan.');
    }

    public function reorder(Request $request, PricingPlan $pricing_plan): RedirectResponse
    {
        $this->authorize('update', $pricing_plan);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:pricing_features,id'],
        ]);

        foreach ($request->input('order') as $index => $featureId) {
            $pricing_plan->features()->updateExistingPivot($featureId, ['order' => $index]);
        }

        return back();
    }
}
