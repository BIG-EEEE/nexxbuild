<?php

namespace App\Http\Requests\Client;

use App\Enums\MilestoneApprovalAction;
use App\Models\ProjectMilestone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MilestoneApprovalActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ProjectMilestone $milestone */
        $milestone = $this->route('milestone');

        return $this->user()->can('approve', $milestone);
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(MilestoneApprovalAction::values())],
            'comment' => ['nullable', 'string', 'max:2000', 'required_if:action,changes_requested'],
        ];
    }
}
