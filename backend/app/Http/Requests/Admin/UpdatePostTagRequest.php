<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('post_tag'));
    }

    public function rules(): array
    {
        $tag = $this->route('post_tag');

        return [
            'name' => ['required', 'string', 'max:50'],
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('post_tags', 'slug')->ignore($tag)],
        ];
    }
}
