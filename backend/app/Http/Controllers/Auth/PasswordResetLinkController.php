<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    /**
     * Always responds with the same generic message regardless of whether
     * the submitted email matches a real account — Laravel's default
     * per-status messages (e.g. "We can't find a user with that email
     * address") make this endpoint an account-enumeration oracle
     * otherwise, on an app whose portal identifies real client emails.
     * The only thing that differs by outcome is whether an email actually
     * goes out, which an attacker can't observe from the response itself.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'If an account exists for that email, a reset link is on its way.');
    }
}
