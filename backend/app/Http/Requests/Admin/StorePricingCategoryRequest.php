<?php

namespace App\Http\Requests\Admin;

use App\Models\PricingCategory;
use Illuminate\Foundation\Http\FormRequest;

class StorePricingCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', PricingCategory::class);
    }

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:pricing_categories,slug'],
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:200'],
            'is_active' => ['boolean'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
