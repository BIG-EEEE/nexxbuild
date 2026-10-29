<?php

namespace App\Enums;

enum RequestCategory: string
{
    case Content = 'content';
    case Feedback = 'feedback';
    case Correction = 'correction';
    case Information = 'information';
    case Approval = 'approval';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::Content => 'Content',
            self::Feedback => 'Feedback',
            self::Correction => 'Correction',
            self::Information => 'Information',
            self::Approval => 'Approval',
            self::General => 'General',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
