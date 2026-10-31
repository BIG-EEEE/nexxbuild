<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('faq'));
    }

    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:200'],
            'answer' => ['required', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'order' => ['integer', 'min:0'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
        ];
    }
}
