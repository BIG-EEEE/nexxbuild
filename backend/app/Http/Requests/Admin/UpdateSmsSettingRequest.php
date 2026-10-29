<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSmsSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-communications');
    }

    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'provider_name' => ['nullable', 'string', 'max:100'],
            'api_endpoint' => ['nullable', 'url', 'max:255'],
            'http_method' => ['required', Rule::in(['GET', 'POST'])],
            'auth_method' => ['required', Rule::in(['bearer', 'header', 'basic', 'query'])],
            'auth_header_name' => ['nullable', 'required_if:auth_method,header', 'string', 'max:100'],
            'auth_query_param' => ['nullable', 'required_if:auth_method,query', 'string', 'max:100'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'api_secret' => ['nullable', 'string', 'max:500'],
            'sender_id' => ['nullable', 'string', 'max:20'],
            'to_param' => ['required', 'string', 'max:100'],
            'message_param' => ['required', 'string', 'max:100'],
            'sender_param' => ['nullable', 'string', 'max:100'],
            'extra_params' => ['nullable', 'array'],
            'extra_params.*' => ['nullable', 'string', 'max:500'],
        ];
    }
}
