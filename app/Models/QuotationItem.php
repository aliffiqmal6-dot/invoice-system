<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $fillable = ['position', 'product_id', 'description', 'details', 'quantity', 'unit', 'unit_price_sen', 'amount_sen'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_price_sen' => 'integer', 'amount_sen' => 'integer', 'position' => 'integer'];
    }

    /** @return BelongsTo<Quotation, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }
}
