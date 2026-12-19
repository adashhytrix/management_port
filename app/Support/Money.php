<?php

namespace App\Support;

final class Money
{
    public const AMOUNT_RULE = 'regex:/^\d{1,10}(?:\.\d{1,2})?$/';

    public static function cents(string $amount): int
    {
        self::require64Bit();
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function format(int $cents): string
    {
        self::require64Bit();

        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private static function require64Bit(): void
    {
        if (PHP_INT_SIZE < 8) {
            throw new \RuntimeException('Fee accounting requires 64-bit PHP.');
        }
    }
}
