<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('form'));
    }

    public function rules(): array
    {
        $form = $this->route('form');

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', Rule::unique('forms', 'slug')->ignore($form)],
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
            'steps' => ['present', 'array'],
            'steps.*.title' => ['required', 'string', 'max:120'],
            'steps.*.description' => ['nullable', 'string', 'max:300'],
            'fields' => ['present', 'array'],
        ];
    }
}
