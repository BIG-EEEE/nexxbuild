<?php

namespace App\Http\Requests\Admin;

use App\Models\HomepageSetting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHomepageSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', HomepageSetting::current());
    }

    public function rules(): array
    {
        return [
            'hero_visible' => ['boolean'],
            'hero_eyebrow' => ['nullable', 'string', 'max:60'],
            'hero_headline_line_1' => ['nullable', 'string', 'max:60'],
            'hero_headline_line_2' => ['nullable', 'string', 'max:60'],
            'hero_supporting_copy' => ['nullable', 'string', 'max:400'],
            'hero_image_path' => ['nullable', 'string', 'max:255'],
            'hero_image_alt' => ['nullable', 'string', 'max:150'],
            'hero_primary_cta_label' => ['nullable', 'string', 'max:60'],
            'hero_primary_cta_href' => ['nullable', 'string', 'max:255'],
            'hero_secondary_cta_label' => ['nullable', 'string', 'max:60'],
            'hero_secondary_cta_href' => ['nullable', 'string', 'max:255'],
            'hero_recent_work_note' => ['nullable', 'string', 'max:150'],

            'work_visible' => ['boolean'],
            'work_heading' => ['nullable', 'string', 'max:60'],
            'work_description' => ['nullable', 'string', 'max:200'],
            'work_count' => ['integer', 'min:1', 'max:6'],
            'work_project_ids' => ['nullable', 'array'],
            'work_project_ids.*' => ['integer', 'exists:projects,id'],

            'trust_visible' => ['boolean'],
            'trust_heading' => ['nullable', 'string', 'max:60'],
            'trust_description' => ['nullable', 'string', 'max:200'],

            'capabilities_visible' => ['boolean'],
            'process_visible' => ['boolean'],
            'whykmd_visible' => ['boolean'],
            'techwall_visible' => ['boolean'],
            'products_visible' => ['boolean'],

            'testimonials_visible' => ['boolean'],
            'testimonials_heading' => ['nullable', 'string', 'max:60'],
            'testimonial_ids' => ['nullable', 'array'],
            'testimonial_ids.*' => ['integer', 'exists:testimonials,id'],

            'faq_visible' => ['boolean'],
            'faq_heading' => ['nullable', 'string', 'max:60'],
            'faq_ids' => ['nullable', 'array'],
            'faq_ids.*' => ['integer', 'exists:faqs,id'],

            'cta_visible' => ['boolean'],
            'cta_heading' => ['nullable', 'string', 'max:100'],
            'cta_copy' => ['nullable', 'string', 'max:300'],
            'cta_button_label' => ['nullable', 'string', 'max:40'],
            'cta_button_href' => ['nullable', 'string', 'max:255'],
        ];
    }
}
