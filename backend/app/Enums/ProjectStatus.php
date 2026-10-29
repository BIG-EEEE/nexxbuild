<?php

namespace App\Enums;

/**
 * Extends the M4 project lifecycle (planning/active/on_hold/completed/
 * archived) rather than replacing it — those five values still mean exactly
 * what they did before. M8 adds the client-communication states around them
 * (inquiry, review, client_approval, cancelled). This is intentionally
 * separate from `is_public`/`published_at` (M4), which gate the public case
 * study — a project can be `completed` and operational-only for years before
 * anyone decides to publish it.
 */
enum ProjectStatus: string
{
    case Inquiry = 'inquiry';
    case Planning = 'planning';
    case Active = 'active';
    case Review = 'review';
    case ClientApproval = 'client_approval';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Archived = 'archived';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Inquiry => 'Inquiry',
            self::Planning => 'Planning',
            self::Active => 'In Progress',
            self::Review => 'Review',
            self::ClientApproval => 'Client Approval',
            self::OnHold => 'On Hold',
            self::Completed => 'Completed',
            self::Archived => 'Archived',
            self::Cancelled => 'Cancelled',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
