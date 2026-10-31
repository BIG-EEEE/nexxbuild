<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function __construct(private readonly InvitationService $invitations) {}

    public function show(string $token): Response|RedirectResponse
    {
        $invitation = $this->invitations->findUsableByToken($token);

        if (! $invitation) {
            return redirect()->route('login')->with('status', 'This invitation link is invalid or has expired.');
        }

        return Inertia::render('Auth/AcceptInvitation', [
            'token' => $token,
            'email' => $invitation->email,
            'role' => $invitation->role,
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->invitations->findUsableByToken($token);

        if (! $invitation) {
            return redirect()->route('login')->with('status', 'This invitation link is invalid or has expired.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $invitation->email,
            'password' => Hash::make($validated['password']),
            'client_id' => $invitation->client_id,
        ]);

        // Not mass-assignable by design (nothing should be able to set this
        // via input) — arriving via a mailed, single-use invitation link is
        // itself proof of email ownership, so it's set explicitly here only.
        $user->forceFill(['email_verified_at' => now()])->save();

        $user->assignRole($invitation->role);

        // accepted_at/revoked_at are deliberately not mass-assignable (state
        // transitions, not user input) — same reasoning as email_verified_at above.
        $invitation->forceFill(['accepted_at' => now()])->save();

        Auth::login($user);

        // A client's first visit gets a short onboarding step (M8 §33)
        // rather than dropping straight into the dashboard; staff roles
        // (invited the same way in principle) skip it entirely.
        if ($user->isClient()) {
            return redirect()->route('portal.onboarding');
        }

        return redirect()->route('portal.dashboard');
    }
}
