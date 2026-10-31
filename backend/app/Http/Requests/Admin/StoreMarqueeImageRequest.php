<?php

namespace App\Http\Requests\Admin;

use App\Models\MarqueeImage;
use Illuminate\Foundation\Http\FormRequest;

class StoreMarqueeImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', MarqueeImage::class);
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
