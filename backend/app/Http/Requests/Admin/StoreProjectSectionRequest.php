<?php

namespace App\Http\Requests\Admin;

use App\Models\ProjectSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project'));
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(ProjectSection::TYPES)],
            // NOT 'required' — a brand-new section is deliberately created
            // with empty content (filled in afterward via its own edit
            // form), and Laravel's `required` rule treats an empty array
            // as missing (`count($value) < 1`), which silently failed
            // validation on every single "Add block" click — a real,
            // confirmed production bug (redirects back looking like
            // success, with no row ever created, no visible error).
            'content' => ['present', 'array'],
            'order' => ['integer', 'min:0'],
        ];
    }
}
