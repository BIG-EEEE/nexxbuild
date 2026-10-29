<?php

namespace App\Http\Requests\Admin;

use App\Models\Technology;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTechnologyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Technology::class);
    }

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:technologies,slug'],
            'name' => ['required', 'string', 'max:60'],
            'icon' => ['nullable', 'string', 'max:60'],
            'category' => ['nullable', 'string', Rule::in(['Build', 'Design', 'Commerce', 'Growth'])],
            // A root-relative path to an official coloured logo shipped with the website, e.g. /tech/color/laravel.svg.
            // Brand-use terms for each logo are still open (decision D-21).
            'logo_path' => ['nullable', 'string', 'max:255', 'regex:#^/(?!/)[A-Za-z0-9._~/-]+$#'],
            'description' => ['nullable', 'string', 'max:500'],
            'order' => ['sometimes', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
