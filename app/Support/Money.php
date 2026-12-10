<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Money is always an integer number of sen. This class converts between typed text and sen
 * without ever passing through a float.
 */
final class Money
{
    /**
     * "1,250.50" → 125050. Accepts an optional "RM" prefix, thousands commas and up to 2 decimals.
     *
     * @throws InvalidArgumentException when the text is not a valid non-negative amount
     */
    public static function parse(string|int $value): int
    {
        if (is_int($value)) {
            if ($value < 0) {
                throw new InvalidArgumentException('Amount cannot be negative.');
            }

            return $value * 100;
        }

        $clean = str_replace([',', ' '], '', preg_replace('/^\s*RM\s*/i', '', trim($value)));

        if (! preg_match('/^(\d{1,13})(?:\.(\d{1,2}))?$/', $clean, $m)) {
            throw new InvalidArgumentException("Not a valid amount: {$value}");
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    public static function isValid(mixed $value): bool
    {
        if (! is_string($value) && ! is_int($value)) {
            return false;
        }

        try {
            self::parse($value);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /** 125050 → "1,250.50" */
    public static function plain(int $sen): string
    {
        $sign = $sen < 0 ? '-' : '';
        $sen = abs($sen);

        return $sign.number_format(intdiv($sen, 100)).'.'.str_pad((string) ($sen % 100), 2, '0', STR_PAD_LEFT);
    }

    /** 125050 → "RM 1,250.50" */
    public static function format(int $sen, string $currency = 'MYR'): string
    {
        $symbol = $currency === 'MYR' ? 'RM' : $currency;

        return $symbol.' '.self::plain($sen);
    }
}
