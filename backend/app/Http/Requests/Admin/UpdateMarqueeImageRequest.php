<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMarqueeImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('marquee_image'));
    }

    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:200'],
            'is_active' => ['boolean'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
