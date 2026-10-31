<?php

namespace App\Http\Requests\Admin;

use App\Models\SocialLink;
use Illuminate\Foundation\Http\FormRequest;

class StoreSocialLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', SocialLink::class);
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:60'],
            'url' => ['required', 'string', 'max:255', 'url'],
            'icon' => ['nullable', 'string', 'max:40'],
            'is_active' => ['boolean'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
