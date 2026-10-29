<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNavigationItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('navigation'));
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'href' => ['required', 'string', 'max:255'],
            'group' => ['required', Rule::in(['primary', 'footer'])],
            'is_active' => ['boolean'],
            'is_external' => ['boolean'],
            'open_in_new_tab' => ['boolean'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
