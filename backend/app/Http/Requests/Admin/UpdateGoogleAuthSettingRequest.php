<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGoogleAuthSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-settings');
    }

    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'client_id' => ['nullable', 'string', 'max:255'],
            // Blank means "leave the stored secret alone" — handled in the
            // controller, not here (same pattern as PaymentSettingController).
            'client_secret' => ['nullable', 'string', 'max:255'],
        ];
    }
}
