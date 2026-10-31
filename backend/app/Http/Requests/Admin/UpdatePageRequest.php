<?php

namespace App\Http\Requests\Admin;

use App\Support\Pages\ReservedSlugs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('page'));
    }

    public function rules(): array
    {
        $page = $this->route('page');

        return [
            'title' => ['required', 'string', 'max:160'],
            'slug' => [
                'required', 'string', 'max:160', 'alpha_dash',
                Rule::unique('pages', 'slug')->ignore($page),
                Rule::notIn(ReservedSlugs::ALL),
            ],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'content' => ['present', 'array'],
            'template' => ['required', 'string', 'in:blank,standard,landing,contact,legal,services,careers'],
            'author_id' => ['required', 'integer', 'exists:users,id'],
            'featured_image' => ['nullable', 'string', 'max:255'],
            'featured_image_alt' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'seo' => ['nullable', 'array'],
            'seo.title' => ['nullable', 'string', 'max:70'],
            'seo.description' => ['nullable', 'string', 'max:160'],
            'seo.canonical_url' => ['nullable', 'string', 'max:255'],
            'seo.og_image' => ['nullable', 'string', 'max:255'],
            'seo.robots' => ['nullable', 'string', 'max:60'],
        ];
    }
}
