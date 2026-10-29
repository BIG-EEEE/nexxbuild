<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectStatus;
use App\Http\Requests\Admin\Concerns\ProjectContentRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    use ProjectContentRules;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project'));
    }

    public function rules(): array
    {
        $project = $this->route('project');

        return array_merge([
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('projects', 'slug')->ignore($project->id)],
            'name' => ['required', 'string', 'max:120'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'status' => ['required', Rule::in(ProjectStatus::values())],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['nullable', 'integer', 'min:0'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],

            'is_public' => ['boolean'],
            'summary' => ['nullable', 'string', 'max:200'],
            'overview' => ['nullable', 'string', 'max:5000'],
            'challenge' => ['nullable', 'string', 'max:5000'],
            'strategy' => ['nullable', 'string', 'max:5000'],
            'results' => ['nullable', 'string', 'max:5000'],
            'featured_image' => ['nullable', 'string', 'max:255'],
            'external_url' => ['nullable', 'string', 'max:255', 'url'],
            'role' => ['nullable', 'string', 'max:120'],
            'is_featured' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'order' => ['integer', 'min:0'],

            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:project_categories,id'],
            'technology_ids' => ['nullable', 'array'],
            'technology_ids.*' => ['integer', 'exists:technologies,id'],
            'service_ids' => ['nullable', 'array'],
            'service_ids.*' => ['integer', 'exists:services,id'],

            'seo' => ['nullable', 'array'],
            'seo.title' => ['nullable', 'string', 'max:70'],
            'seo.description' => ['nullable', 'string', 'max:160'],
            'seo.canonical_url' => ['nullable', 'string', 'max:255'],
            'seo.og_image' => ['nullable', 'string', 'max:255'],
            'seo.robots' => ['nullable', 'string', 'max:60'],
        ], $this->contentRules());
    }
}
