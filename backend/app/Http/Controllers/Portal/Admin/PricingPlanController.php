<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePricingPlanRequest;
use App\Http\Requests\Admin\UpdatePricingPlanRequest;
use App\Models\PricingPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PricingPlanController extends Controller
{
    public function store(StorePricingPlanRequest $request): RedirectResponse
    {
        $plan = PricingPlan::create($request->safe()->except(['prices', 'service_ids']));

        $this->syncPrices($plan, $request->input('prices', []));
        $plan->services()->sync($request->input('service_ids', []));

        return back()->with('success', 'Pricing plan created.');
    }

    public function update(UpdatePricingPlanRequest $request, PricingPlan $pricing_plan): RedirectResponse
    {
        $pricing_plan->update($request->safe()->except(['prices', 'service_ids']));

        $this->syncPrices($pricing_plan, $request->input('prices', []));
        $pricing_plan->services()->sync($request->input('service_ids', []));

        return back()->with('success', 'Pricing plan updated.');
    }

    public function destroy(PricingPlan $pricing_plan): RedirectResponse
    {
        $this->authorize('delete', $pricing_plan);

        $pricing_plan->delete();

        return back()->with('success', 'Pricing plan removed.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', PricingPlan::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:pricing_plans,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            PricingPlan::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }

    /**
     * @param  array<int, array{currency: string, amount: numeric-string|float}>  $prices
     */
    private function syncPrices(PricingPlan $plan, array $prices): void
    {
        $plan->prices()->delete();

        foreach ($prices as $price) {
            $plan->prices()->create([
                'currency' => $price['currency'],
                'amount' => $price['amount'],
            ]);
        }
    }
}
