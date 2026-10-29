<?php

namespace App\Http\Requests\Admin;

use App\Models\PricingPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePricingPlanRequest extends FormRequest
{
    /**
     * Minimum currency set per M7 §8 — an admin can only price a plan in
     * one of these, never an arbitrary 3-letter string a form field might
     * otherwise accept.
     */
    public const CURRENCIES = ['GHS', 'USD', 'EUR', 'GBP'];

    public function authorize(): bool
    {
        return $this->user()->can('create', PricingPlan::class);
    }

    public function rules(): array
    {
        return [
            'pricing_category_id' => ['nullable', 'integer', 'exists:pricing_categories,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'slug' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:pricing_plans,slug'],
            'name' => ['required', 'string', 'max:80'],
            'eyebrow' => ['nullable', 'string', 'max:40'],
            'short_description' => ['nullable', 'string', 'max:150'],
            'long_description' => ['nullable', 'string', 'max:2000'],
            'price_display_mode' => ['required', Rule::in(PricingPlan::DISPLAY_MODES)],
            'billing_label' => ['nullable', 'string', 'max:40'],
            'cta_label' => ['nullable', 'string', 'max:40'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'order' => ['integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:150'],
            'delivery_timeframe' => ['nullable', 'string', 'max:60'],
            'revisions_info' => ['nullable', 'string', 'max:100'],
            'suitability_text' => ['nullable', 'string', 'max:300'],
            'image_path' => ['nullable', 'string', 'max:255'],

            'prices' => ['nullable', 'array'],
            'prices.*.currency' => ['required', Rule::in(self::CURRENCIES)],
            'prices.*.amount' => ['required', 'numeric', 'min:0'],

            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', 'exists:services,id'],
        ];
    }
}
