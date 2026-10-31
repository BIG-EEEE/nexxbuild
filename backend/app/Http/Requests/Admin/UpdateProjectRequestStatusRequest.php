<?php

namespace App\Http\Requests\Admin;

use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use App\Models\ProjectRequest as ProjectRequestModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Staff triage on an existing client request — status/priority/assignment.
 * Not the same action as the client's original submission.
 */
class UpdateProjectRequestStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ProjectRequestModel $projectRequest */
        $projectRequest = $this->route('project_request');

        return $this->user()->can('manage', $projectRequest);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(RequestStatus::values())],
            'priority' => ['required', Rule::in(RequestPriority::values())],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
