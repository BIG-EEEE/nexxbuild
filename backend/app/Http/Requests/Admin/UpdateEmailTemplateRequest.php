<?php

namespace App\Http\Requests\Admin;

use App\Models\EmailTemplate;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmailTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-communications');
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:150'],
            'intro' => ['required', 'string', 'max:2000'],
            'button_label' => ['nullable', 'string', 'max:40'],
            'footer' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Every `{{token}}` used must be on the template's own allow-list
     * (M12 §7) — this is what stops "validate tokens" from being a
     * cosmetic-only rule: a typo'd or invented token fails validation
     * instead of rendering as literal `{{whatever}}` in a live email.
     */
    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function ($validator) {
            $key = (string) $this->route('email_template');
            $allowed = EmailTemplate::TOKENS[$key] ?? [];

            foreach (['subject', 'intro', 'footer'] as $field) {
                $value = (string) $this->input($field);

                if (preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $value, $matches)) {
                    foreach ($matches[1] as $token) {
                        if (! in_array($token, $allowed, true)) {
                            $validator->errors()->add($field, "Unknown token {{{$token}}} — allowed tokens: ".implode(', ', $allowed));
                        }
                    }
                }
            }
        });
    }
}
