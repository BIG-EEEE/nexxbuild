<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTrustItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('trust_item'));
    }

    public function rules(): array
    {
        return [
            'icon' => ['nullable', Rule::in(StoreTrustItemRequest::ICONS)],
            'name' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:150'],
            'is_active' => ['boolean'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
