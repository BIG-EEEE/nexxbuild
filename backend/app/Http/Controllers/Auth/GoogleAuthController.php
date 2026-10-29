<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\GoogleAuthSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * "Sign in with Google" is deliberately login-only, never registration —
 * this app is invite-only (no open /register route, see routes/auth.php),
 * and Google auth must not become a side door around that. A Google
 * account is only ever linked to an EXISTING user matched by verified
 * email; if no such user exists, the attempt is rejected with a clear
 * message rather than silently creating an account. The linked user's
 * role/permissions are never touched — Google auth changes nothing about
 * who a user already is, only how they prove it.
 */
class GoogleAuthController extends Controller
{
    /**
     * Declared against Symfony's base RedirectResponse, not Laravel's
     * subclass — Socialite's ProviderInterface only guarantees the parent
     * type through its interface signature (its concrete implementation
     * does return Illuminate\Http\RedirectResponse, but that's not part of
     * the contract callers can rely on statically).
     */
    public function redirect(): SymfonyRedirectResponse
    {
        $settings = GoogleAuthSetting::current();

        if (! $settings->enabled || ! $settings->isConfigured()) {
            abort(404);
        }

        $this->configureSocialite($settings);

        // Deliberately NOT ->stateless() — the default state parameter is
        // what protects this flow against CSRF (an attacker tricking a
        // victim into completing an OAuth flow the attacker initiated).
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        $settings = GoogleAuthSetting::current();

        if (! $settings->enabled || ! $settings->isConfigured()) {
            abort(404);
        }

        $this->configureSocialite($settings);

        try {
            /** @var SocialiteUser $googleUser */
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect()->route('login')->with('error', 'That sign-in link expired. Please try again.');
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback failed', ['error' => $e->getMessage()]);

            return redirect()->route('login')->with('error', 'Google sign-in failed. Please try again or use your password.');
        }

        $email = $googleUser->getEmail();

        if (blank($email)) {
            return redirect()->route('login')->with('error', 'Your Google account has no verified email to sign in with.');
        }

        $user = User::query()->where('google_id', $googleUser->getId())->first()
            ?? User::query()->where('email', $email)->first();

        if (! $user) {
            return redirect()->route('login')->with(
                'error',
                'No account found for this Google email. Ask an administrator to invite you first.',
            );
        }

        if (! $user->is_active) {
            return redirect()->route('login')->with('error', 'This account has been deactivated.');
        }

        // Link on first successful sign-in — never overwrites an existing
        // link to a *different* Google account, and never touches role,
        // permissions, or any other attribute of the user.
        if ($user->google_id !== $googleUser->getId()) {
            $user->forceFill(['google_id' => $googleUser->getId()])->save();
        }

        Auth::login($user, remember: true);

        request()->session()->regenerate();

        return redirect()->intended(route('portal.dashboard', absolute: false));
    }

    private function configureSocialite(GoogleAuthSetting $settings): void
    {
        config([
            'services.google.client_id' => $settings->client_id,
            'services.google.client_secret' => $settings->client_secret,
            'services.google.redirect' => route('auth.google.callback'),
        ]);
    }
}
