<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProjectAssignmentRole;
use App\Models\Project;
use App\Models\ProjectAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()->can('manage', [ProjectAssignment::class, $project]);
    }

    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->whereNull('client_id')),
                Rule::unique('project_assignments', 'user_id')->where('project_id', $project->id),
            ],
            'role' => ['required', Rule::in(ProjectAssignmentRole::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.exists' => 'Choose a staff member — clients cannot be assigned to a project team.',
            'user_id.unique' => 'This person is already on the project team.',
        ];
    }
}
