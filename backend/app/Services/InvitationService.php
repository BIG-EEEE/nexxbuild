<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Invite-only registration (M0 §E/§M). The raw token is returned once, to
 * be emailed — it is never persisted. Lookups use a SHA-256 digest, the
 * same approach Sanctum uses for personal access tokens: unlike a salted
 * password hash, it supports a direct equality lookup by token alone,
 * which an invitation-accept URL needs since it carries no other identifier.
 */
class InvitationService
{
    private const TTL_HOURS = 72;

    public function create(string $email, string $role, User $invitedBy, ?int $clientId = null): array
    {
        // Duplicate handling: a new invitation for an email with a still-live
        // one revokes the old one first, so at most one usable token exists
        // per email at a time.
        Invitation::query()
            ->pending()
            ->where('email', $email)
            ->update(['revoked_at' => now()]);

        $rawToken = Str::random(48);

        $invitation = Invitation::create([
            'email' => $email,
            'role' => $role,
            'client_id' => $clientId,
            'invited_by' => $invitedBy->id,
            'token_hash' => $this->hash($rawToken),
            'expires_at' => now()->addHours(self::TTL_HOURS),
        ]);

        return [$invitation, $rawToken];
    }

    public function findUsableByToken(string $rawToken): ?Invitation
    {
        return Invitation::query()
            ->pending()
            ->where('token_hash', $this->hash($rawToken))
            ->first();
    }

    public function revoke(Invitation $invitation): void
    {
        $invitation->forceFill(['revoked_at' => now()])->save();
    }

    private function hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }
}
