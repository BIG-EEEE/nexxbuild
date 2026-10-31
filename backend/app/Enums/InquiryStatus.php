<?php

namespace App\Enums;

/**
 * The inquiry→client pipeline (M9 §8) — a lightweight status alongside the
 * existing `handled_at`/`converted_client_id` fields, not a CRM stage
 * system. "Won" is set automatically on conversion; "Lost" is the only
 * other terminal state, for inquiries that go nowhere.
 */
enum InquiryStatus: string
{
    case New = 'new';
    case Reviewing = 'reviewing';
    case Contacted = 'contacted';
    case Proposal = 'proposal';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Reviewing => 'Reviewing',
            self::Contacted => 'Contacted',
            self::Proposal => 'Proposal',
            self::Won => 'Won',
            self::Lost => 'Lost',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
