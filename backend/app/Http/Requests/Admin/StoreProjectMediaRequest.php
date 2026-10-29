<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project'));
    }

    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['screenshot', 'logo', 'video'])],
            'alt_text' => ['nullable', 'string', 'max:200'],
            'caption' => ['nullable', 'string', 'max:200'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
