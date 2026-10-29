<?php

namespace App\Http\Requests\Admin;

use App\Models\PostTag;
use Illuminate\Foundation\Http\FormRequest;

class StorePostTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', PostTag::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:post_tags,slug'],
        ];
    }
}
