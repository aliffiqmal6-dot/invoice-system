<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A planned payment (deposit, balance). A schedule only: it posts nothing to the books. */
class InvoiceInstallment extends Model
{
    protected $fillable = ['position', 'label', 'due_date', 'amount_sen'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'amount_sen' => 'integer', 'position' => 'integer'];
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
