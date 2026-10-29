<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmailSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-communications');
    }

    public function rules(): array
    {
        return [
            // sendmail hands mail to the server's own mail service, for hosts
            // (like the current shared host) that block outgoing SMTP ports.
            'driver' => ['required', Rule::in(['smtp', 'sendmail'])],
            'host' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'username' => ['nullable', 'string', 'max:255'],
            // Write-only — an empty submission means "leave the stored
            // password unchanged," never "clear it" (same convention as
            // PaymentSetting's secret_key).
            'password' => ['nullable', 'string', 'max:255'],
            'encryption' => ['nullable', Rule::in(['tls', 'ssl'])],
            'from_address' => ['nullable', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
            'reply_to' => ['nullable', 'email', 'max:255'],
            'enabled' => ['boolean'],
        ];
    }
}
