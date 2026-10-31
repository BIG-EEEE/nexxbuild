<?php

namespace App\Http\Requests\Admin;

use App\Models\PaymentSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', PaymentSetting::forProvider($this->string('provider')->toString() ?: 'paystack'));
    }

    public function rules(): array
    {
        return [
            'provider' => ['required', Rule::in(array_keys(PaymentSetting::PROVIDERS))],
            'enabled' => ['boolean'],
            'test_mode' => ['boolean'],
            'public_key' => ['nullable', 'string', 'max:255'],
            // Write-only — an empty submission means "leave the stored
            // secret unchanged," never "clear it" (M11 §17).
            'secret_key' => ['nullable', 'string', 'max:255'],
            'webhook_secret' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', Rule::in(['GHS', 'USD', 'EUR', 'GBP'])],
        ];
    }
}
