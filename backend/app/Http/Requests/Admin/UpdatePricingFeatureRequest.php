<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePricingFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('pricing_feature'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
            'icon' => ['nullable', Rule::in(StorePricingFeatureRequest::ICONS)],
            'group' => ['nullable', 'string', 'max:60'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
