<?php

namespace App\Http\Requests\Admin;

use App\Models\ProjectCategory;
use Illuminate\Foundation\Http\FormRequest;

class StoreProjectCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ProjectCategory::class);
    }

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:project_categories,slug'],
            'name' => ['required', 'string', 'max:60'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
