<?php

namespace App\Enums;

enum FileCategory: string
{
    case BrandAssets = 'brand_assets';
    case Content = 'content';
    case Design = 'design';
    case Documents = 'documents';
    case Deliverables = 'deliverables';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::BrandAssets => 'Brand Assets',
            self::Content => 'Content',
            self::Design => 'Design',
            self::Documents => 'Documents',
            self::Deliverables => 'Deliverables',
            self::Other => 'Other',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
