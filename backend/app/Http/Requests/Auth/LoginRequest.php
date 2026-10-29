<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Verifies credentials only — never establishes a session. M18 §C
     * requires a real second factor (email OTP) between a correct
     * password and an authenticated session; Auth::validate() is the
     * correct primitive for that, since (unlike Auth::attempt()) it
     * checks credentials without ever logging the user in.
     */
    public function authenticate(): User
    {
        $this->ensureIsNotRateLimited();

        // `is_active` rides along as an extra query constraint on the
        // same credential check — a deactivated staff member's password
        // still exists and is still correct, so this must be enforced
        // at the query level, not as a separate after-the-fact check
        // that could be forgotten somewhere else.
        $credentials = [...$this->only('email', 'password'), 'is_active' => true];

        if (! Auth::validate($credentials)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        /** @var User $user */
        $user = Auth::getProvider()->retrieveByCredentials($credentials);

        return $user;
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
