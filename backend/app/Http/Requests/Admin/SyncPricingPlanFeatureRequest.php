<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SyncPricingPlanFeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('pricing_plan'));
    }

    public function rules(): array
    {
        return [
            'pricing_feature_id' => ['required', 'integer', 'exists:pricing_features,id'],
            'is_included' => ['boolean'],
            'value_override' => ['nullable', 'string', 'max:60'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
