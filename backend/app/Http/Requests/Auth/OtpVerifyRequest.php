<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Copies LoginRequest's own rate-limiting shape exactly (M18 §C) --
 * RateLimiter keyed manually here rather than route-level `throttle:`,
 * since the key needs the in-flight challenge id, which route middleware
 * can't see.
 */
class OtpVerifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string'],
        ];
    }

    public function ensureIsNotRateLimited(string $challengeId): void
    {
        $key = $this->throttleKey($challengeId);

        if (! RateLimiter::tooManyAttempts($key, 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'code' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(string $challengeId): string
    {
        return "otp-verify|{$challengeId}|{$this->ip()}";
    }
}
