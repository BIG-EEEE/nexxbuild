<?php

namespace App\Http\Requests\Client;

use App\Enums\RequestCategory;
use App\Models\Project;
use App\Models\ProjectRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()->can('createOn', [ProjectRequest::class, $project]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:3000'],
            'category' => ['required', Rule::in(RequestCategory::values())],
        ];
    }
}
