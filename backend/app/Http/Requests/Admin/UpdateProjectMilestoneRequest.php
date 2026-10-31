<?php

namespace App\Http\Requests\Admin;

use App\Enums\MilestoneStatus;
use App\Models\ProjectMilestone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ProjectMilestone $milestone */
        $milestone = $this->route('milestone');

        return $this->user()->can('manage', $milestone);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(MilestoneStatus::values())],
            'due_date' => ['nullable', 'date'],
            'completed_date' => ['nullable', 'date'],
            'client_visible' => ['boolean'],
            'requires_client_approval' => ['boolean'],
        ];
    }
}
