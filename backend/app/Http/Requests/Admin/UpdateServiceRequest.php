<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ServiceContentRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends FormRequest
{
    use ServiceContentRules;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('service'));
    }

    public function rules(): array
    {
        $service = $this->route('service');

        return array_merge([
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('services', 'slug')->ignore($service->id)],
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['required', 'string', 'max:160'],
            'short_description' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'problem' => ['nullable', 'string', 'max:2000'],
            'outcomes' => ['nullable', 'array'],
            'outcomes.*' => ['string', 'max:200'],
            'icon' => ['nullable', 'string', 'max:60'],
            'featured_image' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'is_featured' => ['boolean'],
            'order' => ['integer', 'min:0'],
            'technology_ids' => ['nullable', 'array'],
            'technology_ids.*' => ['integer', 'exists:technologies,id'],
            'seo' => ['nullable', 'array'],
            'seo.title' => ['nullable', 'string', 'max:70'],
            'seo.description' => ['nullable', 'string', 'max:160'],
            'seo.canonical_url' => ['nullable', 'string', 'max:255'],
            'seo.og_image' => ['nullable', 'string', 'max:255'],
            'seo.robots' => ['nullable', 'string', 'max:60'],
        ], $this->contentRules());
    }
}
