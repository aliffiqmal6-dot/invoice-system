<?php

namespace Tests\Unit;

use App\Domain\Sales\DocumentCalculator;
use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyAndCalculatorTest extends TestCase
{
    public static function validAmounts(): array
    {
        return [
            ['1,250.50', 125050], ['RM 10', 1000], ['10.5', 1050], ['0.01', 1], ['2500', 250000], ['  RM1,000.00 ', 100000],
        ];
    }

    #[DataProvider('validAmounts')]
    public function test_parses_amounts_exactly(string $input, int $sen): void
    {
        $this->assertSame($sen, Money::parse($input));
    }

    public static function invalidAmounts(): array
    {
        return [['10.555'], ['-5'], ['abc'], ['1e3'], [''], ['1.2.3'], ['0x10']];
    }

    #[DataProvider('invalidAmounts')]
    public function test_rejects_invalid_amounts(string $input): void
    {
        $this->assertFalse(Money::isValid($input));
        $this->expectException(InvalidArgumentException::class);
        Money::parse($input);
    }

    public function test_formats_sen(): void
    {
        $this->assertSame('RM 1,250.50', Money::format(125050));
        $this->assertSame('0.05', Money::plain(5));
        $this->assertSame('-12.00', Money::plain(-1200));
    }

    public function test_line_amounts_round_half_up_to_the_sen(): void
    {
        $totals = (new DocumentCalculator)->calculate([
            ['quantity' => '1.5', 'unit_price_sen' => 33333],   // 499.995 → 500.00
            ['quantity' => '0.333', 'unit_price_sen' => 100],   // 0.333 → 0.33
            ['quantity' => '3', 'unit_price_sen' => 125000],    // exact
        ]);

        $this->assertSame([50000, 33, 375000], $totals->lineAmounts);
        $this->assertSame(425033, $totals->subtotal);
        $this->assertSame(425033, $totals->total);
        $this->assertSame(0, $totals->tax);
    }

    public function test_percentage_discount_rounds_half_up(): void
    {
        // 12.5% of RM 9.99 = 1.24875 → 1.25
        $totals = (new DocumentCalculator)->calculate([['quantity' => '1', 'unit_price_sen' => 999]], 'percent', 1250);

        $this->assertSame(125, $totals->discount);
        $this->assertSame(874, $totals->total);
    }

    public function test_master_prompt_example_rm2500(): void
    {
        $totals = (new DocumentCalculator)->calculate([
            ['quantity' => '1', 'unit_price_sen' => 220000],
            ['quantity' => '1', 'unit_price_sen' => 30000],
        ]);

        $this->assertSame(250000, $totals->total);
    }

    public function test_discount_cannot_exceed_subtotal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new DocumentCalculator)->calculate([['quantity' => '1', 'unit_price_sen' => 1000]], 'amount', 1001);
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new DocumentCalculator)->calculate([['quantity' => '0', 'unit_price_sen' => 1000]]);
    }
}
