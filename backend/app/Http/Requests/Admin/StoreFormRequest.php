<?php

namespace App\Http\Requests\Admin;

use App\Models\Form;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Form::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', 'unique:forms,slug'],
            'description' => ['nullable', 'string', 'max:300'],
            'is_multistep' => ['boolean'],
            'status' => ['required', Rule::in(['draft', 'active'])],
            'success_message' => ['nullable', 'string', 'max:300'],
            'redirect_url' => ['nullable', 'string', 'max:255'],
            'notify_admin' => ['boolean'],
            'admin_recipient_emails' => ['nullable', 'string', 'max:1000'],
            'send_confirmation' => ['boolean'],
            'confirmation_subject' => ['nullable', 'string', 'max:150'],
            'confirmation_message' => ['nullable', 'string', 'max:500'],
            'recaptcha_enabled' => ['boolean'],
            // Structural shape only — every step/field's actual field-level
            // validation/sanitization happens in FormFieldSanitizer, which
            // also drops anything malformed rather than trusting it.
            'steps' => ['present', 'array'],
            'steps.*.title' => ['required', 'string', 'max:120'],
            'steps.*.description' => ['nullable', 'string', 'max:300'],
            'fields' => ['present', 'array'],
        ];
    }
}
