<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A short, one-screen step after accepting an invitation (M8 §33) — confirm
 * profile/organization, see what's next, enter the portal. Not a wizard.
 */
class OnboardingController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isClient() || $user->onboarded_at !== null) {
            return redirect()->route('portal.dashboard');
        }

        return Inertia::render('Portal/Client/Onboarding', [
            'user' => $user->only('name', 'email'),
            'client' => $user->client?->only(['id', 'name']),
        ]);
    }

    public function complete(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $user->update(['name' => $validated['name']]);
        // Not mass-assignable by design — a state transition, not user
        // input (same pattern as Invitation's accepted_at).
        $user->forceFill(['onboarded_at' => now()])->save();

        return redirect()->route('portal.dashboard');
    }
}
