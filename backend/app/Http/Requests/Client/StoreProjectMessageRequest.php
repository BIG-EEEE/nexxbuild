<?php

namespace App\Http\Requests\Client;

use App\Models\Project;
use App\Models\ProjectMessage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');

        return $this->user()->can('createOn', [ProjectMessage::class, $project]);
    }

    public function rules(): array
    {
        /** @var Project $project */
        $project = $this->route('project');

        return [
            'body' => ['required', 'string', 'max:3000'],
            // Scoped to this project — a bare exists:project_requests,id
            // would let anyone authorized to post on their own project
            // attach a message to a project_request belonging to a
            // different project/client (M16 authorization audit).
            'project_request_id' => [
                'nullable',
                'integer',
                Rule::exists('project_requests', 'id')->where('project_id', $project->id),
            ],
        ];
    }
}
