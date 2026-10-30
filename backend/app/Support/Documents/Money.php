<?php

namespace App\Support\Documents;

/** Money is kept in minor units (pesewas, cents) so totals never pick up floating-point errors. */
final class Money
{
    private const SYMBOLS = [
        'GHS' => 'GH₵', 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'NGN' => '₦', 'ZAR' => 'R', 'KES' => 'KSh',
    ];

    public static function format(int $minor, string $currency): string
    {
        $currency = strtoupper($currency);
        $sign = $minor < 0 ? '-' : '';
        $amount = number_format(abs($minor) / 100, 2, '.', ',');
        $symbol = self::SYMBOLS[$currency] ?? null;

        return $symbol !== null ? "{$sign}{$symbol}{$amount}" : "{$sign}{$currency} {$amount}";
    }
}
