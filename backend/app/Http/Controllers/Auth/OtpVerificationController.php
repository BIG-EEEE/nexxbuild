<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OtpVerifyRequest;
use App\Models\PendingTwoFactorChallenge;
use App\Services\Auth\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The OTP verification step every password login now goes through before
 * a session exists (M18 §C) -- AuthenticatedSessionController::store()
 * issues the challenge and redirects here; nothing before
 * OtpVerificationController::store() succeeds ever calls Auth::login().
 *
 * The in-flight challenge is identified only by a session marker
 * (otp.challenge_id) that this browser received when the challenge was
 * issued -- never a client-submitted id, so there is no way to guess or
 * substitute someone else's challenge.
 */
class OtpVerificationController extends Controller
{
    public function __construct(private readonly OtpService $otp) {}

    public function create(Request $request): Response|RedirectResponse
    {
        $challenge = $this->currentChallenge($request);

        if ($challenge === null) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/VerifyOtp', [
            // Set only immediately after issue()/resend() flashes it for
            // a demo account -- never persisted beyond one request, and
            // never present at all for a real account.
            'demoCode' => $request->session()->get('otp.demo_code'),
            'expiresInMinutes' => $this->otp->expiresInMinutes(),
            'expiresAt' => $challenge->expires_at->toIso8601String(),
        ]);
    }

    public function store(OtpVerifyRequest $request): RedirectResponse
    {
        $challenge = $this->currentChallenge($request);

        if ($challenge === null) {
            return redirect()->route('login');
        }

        $request->ensureIsNotRateLimited((string) $challenge->id);

        // Deliberately never distinguishes "wrong code" from "expired" or
        // "already used" in the message shown to the visitor -- by the
        // time this step is reached, the password was already verified
        // server-side, so there is nothing left to protect by varying the
        // wording; a single generic message just avoids leaking which
        // specific failure mode occurred to anyone watching the network
        // tab.
        if (! $this->otp->verify($challenge, (string) $request->string('code'))) {
            RateLimiter::hit($request->throttleKey((string) $challenge->id));

            throw ValidationException::withMessages([
                'code' => 'That code is incorrect or has expired.',
            ]);
        }

        RateLimiter::clear($request->throttleKey((string) $challenge->id));

        $user = $challenge->user;
        $remember = $challenge->remember;

        $request->session()->forget(['otp.challenge_id', 'otp.demo_code']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('portal.dashboard', absolute: false));
    }

    public function resend(Request $request): RedirectResponse
    {
        $challenge = $this->currentChallenge($request);

        if ($challenge === null) {
            return redirect()->route('login');
        }

        $demoCode = $this->otp->resend($challenge);

        if ($demoCode !== null) {
            $request->session()->put('otp.demo_code', $demoCode);
        } else {
            $request->session()->forget('otp.demo_code');
        }

        return back()->with('success', 'A new code has been sent.');
    }

    private function currentChallenge(Request $request): ?PendingTwoFactorChallenge
    {
        $id = $request->session()->get('otp.challenge_id');

        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $challenge = PendingTwoFactorChallenge::find($id);

        if ($challenge === null || $challenge->isVerified()) {
            return null;
        }

        return $challenge;
    }
}
