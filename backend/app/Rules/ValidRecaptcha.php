<?php

namespace App\Rules;

use App\Services\Security\RecaptchaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A no-op when reCAPTCHA isn't configured/enabled (RecaptchaService::verify
 * already returns true in that case) — attaching this rule to a form field
 * is always safe, it never blocks submissions on an install that hasn't
 * set reCAPTCHA up.
 *
 * IMPORTANT: a plain (non-implicit) rule is skipped entirely by Laravel's
 * validator when its field is absent from the request — which would let a
 * bot bypass verification simply by never sending `recaptcha_token` at
 * all. `Illuminate\Contracts\Validation\ImplicitRule` looks like the fix,
 * but in this Laravel version it extends the OLD passes()/message() Rule
 * contract, not this ValidationRule interface, so it can't be combined
 * with this class. Callers MUST instead enforce this via the FormRequest's
 * withValidator() `after()` hook (see StoreContactRequest) rather than
 * relying on the rules() array alone to guarantee it always runs.
 */
class ValidRecaptcha implements ValidationRule
{
    public function __construct(private readonly ?string $action = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $verified = app(RecaptchaService::class)->verify(is_string($value) ? $value : null, $this->action);

        if (! $verified) {
            $fail('We could not verify you are human. Please try again.');
        }
    }
}
