<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\QuotationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Quotation extends SalesDocument
{
    /** @use HasFactory<QuotationFactory> */
    use HasFactory;

    protected $fillable = [...self::DRAFT_FIELDS, 'valid_until'];

    protected $attributes = ['status' => 'draft', 'discount_type' => 'none', 'discount_value' => 0, 'currency' => 'MYR', 'revision' => 1, 'revising' => false];

    protected function casts(): array
    {
        return [
            ...$this->baseCasts(),
            'valid_until' => 'date',
            'accepted_at' => 'immutable_datetime',
            'rejected_at' => 'immutable_datetime',
            'acceptance_evidence' => 'array',
        ];
    }

    public function docType(): string
    {
        return 'quotation';
    }

    public function numberPrefix(Company $company): string
    {
        return $company->quotation_prefix;
    }

    /** @return HasMany<QuotationItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class)->orderBy('position');
    }

    /** @return HasOne<Invoice, $this> */
    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * Expiry is derived, never stored: an issued quotation past its validity date.
     */
    public function isExpired(?CarbonImmutable $today = null): bool
    {
        $today ??= CarbonImmutable::now($this->company->timezone)->startOfDay();

        return $this->status === 'issued' && $this->valid_until !== null && $this->valid_until->lt($today);
    }

    public function displayStatus(): string
    {
        return $this->isExpired() ? 'expired' : $this->status;
    }
}
