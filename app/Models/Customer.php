<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use BelongsToCompany, HasFactory;

    public const FIELDS = [
        'type', 'name', 'contact_person', 'registration_no', 'tin', 'sst_registration_no',
        'email', 'phone', 'address_line1', 'address_line2', 'postcode', 'city', 'state', 'notes', 'is_active',
    ];

    protected $fillable = self::FIELDS;

    protected $attributes = ['type' => 'person', 'is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<Quotation, $this> */
    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return list<string> */
    public function addressLines(): array
    {
        return array_values(array_filter([
            $this->address_line1,
            $this->address_line2,
            trim(($this->postcode ?? '').' '.($this->city ?? '')),
            $this->state,
        ], fn ($line) => filled($line)));
    }
}
