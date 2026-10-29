<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project_category'));
    }

    public function rules(): array
    {
        $category = $this->route('project_category');

        return [
            'slug' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('project_categories', 'slug')->ignore($category->id)],
            'name' => ['required', 'string', 'max:60'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
