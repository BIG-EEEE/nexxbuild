<?php

namespace App\Http\Requests\Admin;

use App\Enums\MilestoneStatus;
use App\Models\ProjectMilestone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The narrow "move this forward" action a Developer can take on their
 * assigned project's milestones — distinct from UpdateProjectMilestoneRequest,
 * which edits the full milestone and stays manage-all-projects-only.
 */
class UpdateProjectMilestoneStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ProjectMilestone $milestone */
        $milestone = $this->route('milestone');

        return $this->user()->can('updateStatus', $milestone);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(MilestoneStatus::values())],
        ];
    }
}
