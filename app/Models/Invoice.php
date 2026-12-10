<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends SalesDocument
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected $fillable = [...self::DRAFT_FIELDS, 'due_date'];

    protected $attributes = [
        'status' => 'draft', 'service_status' => 'scheduled', 'discount_type' => 'none', 'discount_value' => 0, 'currency' => 'MYR',
        'revision' => 1, 'revising' => false,
    ];

    protected function casts(): array
    {
        return [
            ...$this->baseCasts(),
            'due_date' => 'date',
            'voided_at' => 'immutable_datetime',
        ];
    }

    public function docType(): string
    {
        return 'invoice';
    }

    public function numberPrefix(Company $company): string
    {
        return $company->invoice_prefix;
    }

    /** @return HasMany<InvoiceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    /** @return HasMany<InvoiceInstallment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(InvoiceInstallment::class)->orderBy('position');
    }

    /** @return BelongsTo<Quotation, $this> */
    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    /**
     * Payments arrive in Phase 3. Until then nothing has been paid, so the balance is the total.
     */
    public function balanceSen(): int
    {
        return $this->status === 'voided' ? 0 : $this->total_sen;
    }

    public function isOverdue(?CarbonImmutable $today = null): bool
    {
        $today ??= CarbonImmutable::now($this->company->timezone)->startOfDay();

        return $this->status === 'issued' && $this->due_date !== null && $this->due_date->lt($today) && $this->balanceSen() > 0;
    }
}
