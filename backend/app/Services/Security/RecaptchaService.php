<?php

namespace App\Services\Security;

use App\Models\RecaptchaSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Server-side reCAPTCHA verification only — a client-side "success" flag is
 * never trusted (that's just an unauthenticated boolean anyone can forge).
 * Every check re-verifies the token against Google's siteverify endpoint
 * with our own secret key. Degrades safely: if reCAPTCHA isn't configured,
 * verification isn't required at all rather than blocking every submission.
 */
class RecaptchaService
{
    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    public function isEnabled(): bool
    {
        $settings = RecaptchaSetting::current();

        return $settings->enabled && $settings->isConfigured();
    }

    /**
     * @param  string|null  $expectedAction  Only checked for v3 — Google
     *                                       returns the action name the token was generated for, and a
     *                                       mismatch (e.g. a token minted for a different form) is rejected.
     */
    public function verify(?string $token, ?string $expectedAction = null): bool
    {
        if (! $this->isEnabled()) {
            return true;
        }

        if (blank($token)) {
            return false;
        }

        $settings = RecaptchaSetting::current();

        try {
            $response = Http::asForm()->timeout(10)->post(self::VERIFY_URL, [
                'secret' => $settings->secret_key,
                'response' => $token,
            ]);
        } catch (Throwable $e) {
            // A provider outage must never silently disable the form's
            // spam protection by treating every submission as verified —
            // but it also shouldn't be indistinguishable from a real
            // failed attempt. Log it and fail closed; an admin who
            // disables reCAPTCHA during an outage gets the form working
            // again immediately, no code change needed.
            Log::warning('reCAPTCHA verification request failed', ['error' => $e->getMessage()]);

            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        $body = $response->json();

        if (! ($body['success'] ?? false)) {
            return false;
        }

        if ($settings->mode === 'v3') {
            $score = (float) ($body['score'] ?? 0);

            if ($score < $settings->score_threshold) {
                return false;
            }

            if ($expectedAction !== null && ($body['action'] ?? null) !== $expectedAction) {
                return false;
            }
        }

        return true;
    }
}
