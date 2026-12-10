<?php

namespace App\Domain\Sales;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * The single place where document amounts are calculated.
 *
 * Rounding policy: each line amount = quantity × unit price, rounded half-up to the sen.
 * Percentage discount = subtotal × rate, rounded half-up to the sen. Totals are sums of
 * already-rounded integers. Tax is 0 until a verified, approved tax rule exists.
 */
final class DocumentCalculator
{
    /**
     * @param  list<array{quantity: string|int, unit_price_sen: int}>  $lines
     * @param  'none'|'percent'|'amount'  $discountType
     * @param  int  $discountValue  basis points (10.5% = 1050) for percent, sen for amount
     */
    public function calculate(array $lines, string $discountType = 'none', int $discountValue = 0): DocumentTotals
    {
        $amounts = [];
        $subtotal = 0;

        foreach ($lines as $line) {
            $quantity = BigDecimal::of((string) $line['quantity']);
            if ($quantity->isNegativeOrZero()) {
                throw new InvalidArgumentException('Quantity must be more than zero.');
            }
            if ($line['unit_price_sen'] < 0) {
                throw new InvalidArgumentException('Unit price cannot be negative.');
            }

            $amount = $quantity->multipliedBy($line['unit_price_sen'])->toScale(0, RoundingMode::HalfUp)->toInt();
            $amounts[] = $amount;
            $subtotal += $amount;
        }

        $discount = match ($discountType) {
            'none' => 0,
            'percent' => $this->percentOf($subtotal, $discountValue),
            'amount' => $discountValue,
            default => throw new InvalidArgumentException("Unknown discount type: {$discountType}"),
        };

        if ($discount < 0 || $discount > $subtotal) {
            throw new InvalidArgumentException('Discount cannot be more than the subtotal.');
        }

        $tax = 0;

        return new DocumentTotals($amounts, $subtotal, $discount, $tax, $subtotal - $discount + $tax);
    }

    private function percentOf(int $subtotal, int $basisPoints): int
    {
        if ($basisPoints < 0 || $basisPoints > 10000) {
            throw new InvalidArgumentException('Percentage must be between 0 and 100.');
        }

        return BigDecimal::of($subtotal)
            ->multipliedBy($basisPoints)
            ->dividedBy(10000, 0, RoundingMode::HalfUp)
            ->toInt();
    }
}
