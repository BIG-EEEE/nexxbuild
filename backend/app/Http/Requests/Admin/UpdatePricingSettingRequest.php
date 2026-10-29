<?php

namespace App\Http\Requests\Admin;

use App\Models\PricingSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePricingSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', PricingSetting::current());
    }

    public function rules(): array
    {
        return [
            'hero_eyebrow' => ['nullable', 'string', 'max:40'],
            'hero_heading' => ['nullable', 'string', 'max:120'],
            'hero_subtext' => ['nullable', 'string', 'max:300'],
            'decision_heading' => ['nullable', 'string', 'max:100'],
            'decision_copy' => ['nullable', 'string', 'max:400'],
            'custom_heading' => ['nullable', 'string', 'max:100'],
            'custom_copy' => ['nullable', 'string', 'max:400'],
            'custom_cta_label' => ['nullable', 'string', 'max:40'],
            'custom_cta_href' => ['nullable', 'string', 'max:255'],
            'faq_ids' => ['nullable', 'array'],
            'faq_ids.*' => ['integer', 'exists:faqs,id'],
            'default_currency' => ['required', Rule::in(StorePricingPlanRequest::CURRENCIES)],
            'enabled_currencies' => ['required', 'array', 'min:1'],
            'enabled_currencies.*' => [Rule::in(StorePricingPlanRequest::CURRENCIES)],
            'seo' => ['nullable', 'array'],
            'seo.title' => ['nullable', 'string', 'max:70'],
            'seo.description' => ['nullable', 'string', 'max:160'],
            'seo.canonical_url' => ['nullable', 'string', 'max:255'],
            'seo.og_image' => ['nullable', 'string', 'max:255'],
            'seo.robots' => ['nullable', 'string', 'max:60'],
        ];
    }
}
