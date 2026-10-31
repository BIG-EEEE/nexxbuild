<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single in-flight OTP login challenge (M18 §C) -- one row per attempt,
 * not a column on `users`, since this is a transient, short-lived
 * artifact rather than a persistent property of the account. Password
 * verification already succeeded (via Auth::validate(), which never
 * creates a session) by the time one of these exists; the only thing
 * left to prove is possession of the account's email inbox.
 */
#[Fillable(['user_id', 'code_hash', 'expires_at', 'attempts', 'verified_at', 'ip_address', 'remember'])]
class PendingTwoFactorChallenge extends Model
{
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'attempts' => 'integer',
            'remember' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function hasAttemptsRemaining(int $limit = 5): bool
    {
        return $this->attempts < $limit;
    }
}
