<?php

namespace App\Domain\Sales;

final readonly class DocumentTotals
{
    /**
     * @param  list<int>  $lineAmounts  sen, in line order
     */
    public function __construct(
        public array $lineAmounts,
        public int $subtotal,
        public int $discount,
        public int $tax,
        public int $total,
    ) {}
}
