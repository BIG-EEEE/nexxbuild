<?php

namespace App\Http\Requests\Admin;

use App\Enums\MilestoneStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()->can('manageOperations', $project);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(MilestoneStatus::values())],
            'due_date' => ['nullable', 'date'],
            'client_visible' => ['boolean'],
            'requires_client_approval' => ['boolean'],
        ];
    }
}
