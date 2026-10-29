<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePricingSettingRequest;
use App\Models\PricingSetting;
use Illuminate\Http\RedirectResponse;

class PricingSettingController extends Controller
{
    public function update(UpdatePricingSettingRequest $request): RedirectResponse
    {
        $settings = PricingSetting::current();
        $settings->update($request->safe()->except('seo'));

        if ($seo = $request->input('seo')) {
            $settings->seo()->updateOrCreate([], array_filter($seo));
        }

        return back()->with('success', 'Pricing settings updated.');
    }
}
