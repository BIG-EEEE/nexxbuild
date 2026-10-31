<?php

namespace App\Enums;

/**
 * Who is working on a project (M9 §5) — deliberately just two roles, not a
 * resourcing/capacity system. "Manager" marks the staff member steering the
 * engagement; "Developer" covers everyone else doing the work.
 */
enum ProjectAssignmentRole: string
{
    case Manager = 'manager';
    case Developer = 'developer';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Manager',
            self::Developer => 'Developer',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
