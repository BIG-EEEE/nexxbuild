<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use App\Support\Pages\ReservedSlugs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Page::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'slug' => [
                'required', 'string', 'max:160', 'alpha_dash', 'unique:pages,slug',
                Rule::notIn(ReservedSlugs::ALL),
            ],
            'excerpt' => ['nullable', 'string', 'max:300'],
            // Structural shape only — every block's actual field-level
            // validation/sanitization happens in BlockSanitizer, the same
            // one Post uses, which also drops anything malformed rather
            // than trusting it. `present` not `required` — a brand-new
            // page's block canvas legitimately starts empty.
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
