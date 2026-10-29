<?php

namespace App\Enums;

enum ProductType: string
{
    case Digital = 'digital';
    case Service = 'service';
    case Package = 'package';

    public function label(): string
    {
        return match ($this) {
            self::Digital => 'Digital product',
            self::Service => 'Service',
            self::Package => 'Package',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
