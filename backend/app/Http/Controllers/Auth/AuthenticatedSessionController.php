<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\GoogleAuthSetting;
use App\Services\Auth\OtpService;
use App\Support\Demo\DemoAccounts;
use App\Support\Demo\DemoMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        $google = GoogleAuthSetting::current();

        return Inertia::render('Auth/Login', [
            'googleEnabled' => $google->enabled && $google->isConfigured(),
            'demoAccounts' => DemoMode::enabled()
                ? collect(DemoAccounts::all())
                    ->map(fn (array $account, string $key) => [
                        'key' => $key,
                        'role' => $account['role'],
                        'label' => $account['label'],
                        'headline' => $account['headline'],
                        'email' => $account['email'],
                        'password' => DemoAccounts::PASSWORD,
                    ])
                    ->values()
                : null,
        ]);
    }

    /**
     * M18 §C: a correct password never creates a session by itself
     * anymore. This only verifies credentials (LoginRequest::authenticate()
     * uses Auth::validate(), never Auth::attempt()) and issues an OTP
     * challenge — the actual session is created only by
     * OtpVerificationController::store(), after the code is verified.
     *
     * OTP_DISABLED (env, defaults false) is a temporary emergency escape
     * hatch for the outbound-mail outage (the Hostinger SMTP credential
     * is currently rejected, so no OTP code can be emailed to anyone):
     * with it set, a correct password logs in immediately, same as
     * before M18. This removes the second factor entirely while it's
     * on — it must be unset the moment SMTP is working again.
     */
    public function store(LoginRequest $request, OtpService $otp): RedirectResponse
    {
        $user = $request->authenticate();

        if (config('cms.otp_disabled')) {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('portal.dashboard', absolute: false));
        }

        ['challenge' => $challenge, 'demoCode' => $demoCode] = $otp->issue($user, $request->boolean('remember'), $request);

        $request->session()->put('otp.challenge_id', $challenge->id);

        if ($demoCode !== null) {
            $request->session()->put('otp.demo_code', $demoCode);
        }

        return redirect()->route('otp.verify');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
