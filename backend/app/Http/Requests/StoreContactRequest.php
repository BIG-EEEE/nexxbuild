<?php

namespace App\Http\Requests;

use App\Services\Security\RecaptchaService;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:120'],
            'service' => ['nullable', 'string', 'max:120'],
            // Never trust a submitted plan id blindly (M7 §17/§30) — must
            // reference a real, currently-active plan, not just any row
            // that ever existed.
            'pricing_plan_id' => ['nullable', 'integer', Rule::exists('pricing_plans', 'id')->where('is_active', true)],
            'message' => ['required', 'string', 'max:5000'],
            // Honeypot — a real visitor never sees or fills this field, so
            // it's allowed to be present but must always be empty.
            'website' => ['prohibited'],
        ];
    }

    /**
     * reCAPTCHA is enforced here, not in rules() — a plain rule attached to
     * `recaptcha_token` would be silently skipped whenever a bot simply
     * omits that field from the request. `after()` always runs regardless
     * of which fields were submitted. RecaptchaService::verify() is
     * already a no-op when reCAPTCHA isn't enabled/configured, so this
     * never blocks a form on an unconfigured install.
     */
    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            $verified = app(RecaptchaService::class)->verify($this->input('recaptcha_token'), 'contact');

            if (! $verified) {
                $validator->errors()->add('recaptcha_token', 'We could not verify you are human. Please try again.');
            }
        });
    }
}
