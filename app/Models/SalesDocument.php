<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Shared behaviour of quotations and invoices: line items, totals, snapshots, links and delivery log.
 */
abstract class SalesDocument extends Model
{
    use BelongsToCompany;

    /** Fields a draft may change through the editor. */
    public const DRAFT_FIELDS = [
        'customer_id', 'issue_date', 'event_date', 'event_time', 'venue', 'duration', 'booking_reference',
        'notes', 'terms', 'discount_type', 'discount_value',
    ];

    /** "quotation" or "invoice": the morph alias, used in URLs, numbering and snapshots. */
    abstract public function docType(): string;

    abstract public function numberPrefix(Company $company): string;

    /** @return HasMany<Model, $this> */
    abstract public function items(): HasMany;

    protected function baseCasts(): array
    {
        return [
            'issue_date' => 'date',
            'event_date' => 'date',
            'issued_at' => 'immutable_datetime',
            'discount_value' => 'integer',
            'subtotal_sen' => 'integer',
            'discount_sen' => 'integer',
            'tax_sen' => 'integer',
            'total_sen' => 'integer',
            'revision' => 'integer',
            'revising' => 'boolean',
            'revised_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** @return MorphMany<DocumentSnapshot, $this> */
    public function snapshots(): MorphMany
    {
        return $this->morphMany(DocumentSnapshot::class, 'documentable')->orderByDesc('version');
    }

    /** @return MorphOne<DocumentSnapshot, $this> */
    public function latestSnapshot(): MorphOne
    {
        return $this->morphOne(DocumentSnapshot::class, 'documentable')->ofMany('version', 'max');
    }

    /** @return MorphMany<DocumentLink, $this> */
    public function links(): MorphMany
    {
        return $this->morphMany(DocumentLink::class, 'documentable')->latest();
    }

    /** @return MorphMany<DeliveryLog, $this> */
    public function deliveries(): MorphMany
    {
        return $this->morphMany(DeliveryLog::class, 'documentable')->latest('created_at');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function displayNumber(): string
    {
        return $this->number ?? __('Draft');
    }
}
