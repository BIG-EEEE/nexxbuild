<?php

namespace App\Http\Requests\Admin;

use App\Models\Faq;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Faq::class);
    }

    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:200'],
            'answer' => ['required', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'order' => ['integer', 'min:0'],
            // Nullable = global FAQ; otherwise scoped to that service.
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
        ];
    }
}
