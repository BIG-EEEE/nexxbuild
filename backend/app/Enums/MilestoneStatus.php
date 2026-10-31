<?php

namespace App\Enums;

enum MilestoneStatus: string
{
    case Upcoming = 'upcoming';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Approved = 'approved';
    case Complete = 'complete';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Upcoming',
            self::InProgress => 'In Progress',
            self::Review => 'In Review',
            self::Approved => 'Approved',
            self::Complete => 'Complete',
            self::Blocked => 'Blocked',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
