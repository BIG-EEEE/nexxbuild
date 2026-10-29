<?php

namespace App\Services\Auth;

use App\Mail\OtpMail;
use App\Models\PendingTwoFactorChallenge;
use App\Models\User;
use App\Support\Demo\DemoAccounts;
use App\Support\Demo\DemoMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * The single place every OTP-gated login path issues, verifies, and
 * resends a code (M18 §C) -- AuthenticatedSessionController is the only
 * caller today, but this exists as its own service (rather than living
 * directly in the controller) so a future OTP-gated entry point never has
 * a reason to duplicate this logic.
 */
class OtpService
{
    private const EXPIRES_IN_MINUTES = 8;

    private const MAX_ATTEMPTS = 5;

    /**
     * `demoCode` is the plaintext code, present only when this is a demo
     * account whose code was never emailed (see deliver()) -- the only
     * place the plaintext code is ever recoverable after this call
     * returns, since it's hashed before being persisted.
     *
     * @return array{challenge: PendingTwoFactorChallenge, demoCode: ?string}
     */
    public function issue(User $user, bool $remember, Request $request): array
    {
        $code = (string) random_int(100000, 999999);

        $challenge = PendingTwoFactorChallenge::create([
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES),
            'ip_address' => $request->ip(),
            'remember' => $remember,
        ]);

        try {
            $isDemo = $this->deliver($user, $code);
        } catch (ValidationException $e) {
            // The code never reached the inbox: don't leave an unusable challenge behind.
            $challenge->delete();

            throw $e;
        }

        return ['challenge' => $challenge, 'demoCode' => $isDemo ? $code : null];
    }

    /**
     * @return ?string the plaintext demo code, or null for a real account
     */
    public function resend(PendingTwoFactorChallenge $challenge): ?string
    {
        $code = (string) random_int(100000, 999999);

        // Deliberately does not reset `attempts` -- resend must never
        // become a way to reset the verification attempt budget.
        $challenge->update([
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES),
        ]);

        $isDemo = $this->deliver($challenge->user, $code);

        return $isDemo ? $code : null;
    }

    public function verify(PendingTwoFactorChallenge $challenge, string $code): bool
    {
        if ($challenge->isVerified() || $challenge->isExpired() || ! $challenge->hasAttemptsRemaining(self::MAX_ATTEMPTS)) {
            return false;
        }

        if (! Hash::check($code, $challenge->code_hash)) {
            $challenge->increment('attempts');

            return false;
        }

        $challenge->forceFill(['verified_at' => now()])->save();

        return true;
    }

    public function expiresInMinutes(): int
    {
        return self::EXPIRES_IN_MINUTES;
    }

    public function maxAttempts(): int
    {
        return self::MAX_ATTEMPTS;
    }

    /**
     * Real accounts always get a real email, no exceptions. The one
     * carve-out is the fixed, publicly-documented demo account list in
     * demo mode -- those don't have a real inbox a CodeCanyon reviewer
     * can check, so the code is shown on-screen instead (see
     * OtpVerificationController::create()) and never queued for
     * delivery at all here, not even attempted and left to fail
     * silently. Gated on both DemoMode::enabled() and the fixed
     * allowlist together -- never on the config flag alone -- so a real
     * customer's installation (DEMO_MODE left on by mistake) can never
     * have its OTP suppressed just because the flag is set.
     *
     * @return bool true when this was a demo account and the email was
     *              skipped entirely (never queued, never attempted)
     */
    private function deliver(User $user, string $code): bool
    {
        if ($this->isDemoAccount($user)) {
            return true;
        }

        try {
            Mail::to($user->email)->send(new OtpMail($code, self::EXPIRES_IN_MINUTES));
        } catch (TransportExceptionInterface $e) {
            // A mail server outage must not turn the sign-in page into a 500:
            // log it for the admin and send the user back with a clear reason.
            report($e);

            throw ValidationException::withMessages([
                'email' => "We couldn't send your sign-in code just now. Please try again in a few minutes.",
            ]);
        }

        return false;
    }

    public function isDemoAccount(User $user): bool
    {
        if (! DemoMode::enabled()) {
            return false;
        }

        return collect(DemoAccounts::all())->contains('email', $user->email);
    }
}
