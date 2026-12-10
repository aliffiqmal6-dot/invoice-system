<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    /** Fields an Admin may edit on the company settings screen. */
    public const EDITABLE = [
        'legal_name', 'trading_name', 'ssm_registration_no', 'tin', 'sst_registration_no',
        'address_line1', 'address_line2', 'postcode', 'city', 'state', 'phone', 'email', 'website',
        'bank_name', 'bank_account_name', 'bank_account_no',
        'default_locale', 'fiscal_year_start_month', 'default_payment_terms_days',
        'quotation_terms', 'invoice_terms',
    ];

    /** Fields shown only to users allowed to see bank details. */
    public const BANK_FIELDS = ['bank_name', 'bank_account_name', 'bank_account_no'];

    protected $fillable = self::EDITABLE;

    protected function casts(): array
    {
        return [
            'fiscal_year_start_month' => 'integer',
            'default_payment_terms_days' => 'integer',
        ];
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function displayName(): string
    {
        return $this->trading_name ?: $this->legal_name;
    }

    /**
     * Setup items the owner still has to fill in. Used by the dashboard checklist.
     *
     * @return list<string>
     */
    public function missingSetupFields(): array
    {
        $required = ['ssm_registration_no', 'address_line1', 'phone', 'email', 'bank_name', 'bank_account_no'];

        return array_values(array_filter($required, fn (string $field) => blank($this->{$field})));
    }
}
