<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\OtpVerificationController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

// No open /register route — invite-only (M0 §M).
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    // Rate limiting for login is handled inside LoginRequest::ensureIsNotRateLimited()
    // (keyed by email+IP, 5 attempts), not route middleware — it needs the submitted
    // email to key the limiter, which route-level `throttle:` doesn't have access to.
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // M18 §C — the OTP step every password login now goes through before
    // a session exists. Still under `guest` middleware: nobody reaching
    // this step is authenticated yet, and never will be until
    // OtpVerificationController::store() succeeds. Verify/resend are
    // rate-limited by challenge id + IP inside the controller/request,
    // same reasoning as the login route above.
    Route::get('otp/verify', [OtpVerificationController::class, 'create'])->name('otp.verify');
    Route::post('otp/verify', [OtpVerificationController::class, 'store'])->name('otp.verify.store');
    Route::post('otp/resend', [OtpVerificationController::class, 'resend'])
        ->middleware('throttle:3,1,otp-resend')
        ->name('otp.resend');

    // "Sign in with Google" — login-only, never registration; see
    // GoogleAuthController's own docblock for why. Both routes 404 unless
    // a Super Admin has actually enabled + configured it.
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        // Unnamed `throttle:X,Y` keys only by IP+domain, with no route in the
        // key — every unprefixed throttle on the same visitor shares one
        // bucket. The trailing segment here is the prefix that gives each
        // route its own counter.
        ->middleware('throttle:6,1,password-email')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');

    Route::get('invitations/{token}/accept', [InvitationController::class, 'show'])
        ->name('invitations.accept');
    Route::post('invitations/{token}/accept', [InvitationController::class, 'store'])
        ->middleware('throttle:6,1,invitations-accept')
        ->name('invitations.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1,verification-verify'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1,verification-send')
        ->name('verification.send');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
